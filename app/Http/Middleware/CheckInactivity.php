<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckInactivity
{
    /**
     * Tiempo límite de inactividad en segundos (15 minutos = 900 segundos).
     */
    protected int $timeout = 900;

    /**
     * Valida el tiempo de inactividad de la sesión del usuario.
     * Si supera el límite permitido, cierra la sesión de forma segura.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $lastActivity = session('last_activity_time');

            if ($lastActivity && (time() - $lastActivity) > $this->timeout) {
                if ($uid = Auth::id()) {
                    Cache::forget('user_online_' . $uid);
                }
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson() || $request->isXmlHttpRequest()) {
                    return response()->json([
                        'expired' => true,
                        'message' => 'Sesión expirada por inactividad.',
                    ], 401);
                }

                return redirect()->route('login')->with('warning', 'Tu sesión se cerró automáticamente por inactividad (15 minutos sin uso). Por tu seguridad, vuelve a ingresar.');
            }

            if ($request->routeIs('tipo-cambio.actual')
                || ($request->routeIs('cotizaciones.index') && $request->boolean('refrescar_tc'))) {
                return $next($request);
            }

            // Actualizar la marca de tiempo de la última actividad y estado de conexión
            session(['last_activity_time' => time()]);
            $user = Auth::user();
            if ($user) {
                Cache::put('user_online_' . $user->id, true, now()->addMinutes(5));
                if (!$user->ultima_conexion || $user->ultima_conexion->lt(now()->subMinute())) {
                    $ahora = now();
                    DB::table('users')->where('id', $user->id)->update(['ultima_conexion' => $ahora]);
                    $user->ultima_conexion = $ahora;
                }
            }
        }

        return $next($request);
    }
}
