<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    // Muestra la pantalla de Login
    public function showLoginForm() {
        if (Auth::check()) {
            return redirect('/inicio'); // Si ya tiene sesión, lo manda adentro
        }
        return view('auth.login');
    }

    // Procesa el inicio de sesión
    public function login(Request $request) {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            if (Auth::user()->activo === false) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'El acceso de esta cuenta está inhabilitado. Contacta al administrador.',
                ])->onlyInput('email');
            }

            $request->session()->regenerate();
            $request->session()->put('last_activity_time', time());

            if ($uid = Auth::id()) {
                DB::table('users')->where('id', $uid)->update(['ultima_conexion' => now()]);
                Cache::put('user_online_' . $uid, true, now()->addMinutes(5));
            }

            return redirect()->intended('/inicio');
        }

        return back()->withErrors([
            'email' => 'El usuario o la contraseña son incorrectos.',
        ])->onlyInput('email');
    }

    // Cierra la sesión
    public function logout(Request $request) {
        if ($uid = Auth::id()) {
            DB::table('users')->where('id', $uid)->update(['ultima_conexion' => now()]);
            Cache::forget('user_online_' . $uid);
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
}
