<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('users')->where('rol', '!=', 'admin')->get() as $usuario) {
            $permisos = is_string($usuario->permisos) ? json_decode($usuario->permisos, true) : $usuario->permisos;
            if (!is_array($permisos)) continue;
            if (in_array('productos', $permisos, true) || in_array('inventario', $permisos, true)) {
                if (!in_array('compras', $permisos, true)) {
                    $permisos[] = 'compras';
                    DB::table('users')->where('id', $usuario->id)->update(['permisos' => json_encode(array_values($permisos))]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('users')->where('rol', '!=', 'admin')->get() as $usuario) {
            $permisos = is_string($usuario->permisos) ? json_decode($usuario->permisos, true) : $usuario->permisos;
            if (!is_array($permisos) || !in_array('compras', $permisos, true)) continue;
            $permisos = array_values(array_diff($permisos, ['compras']));
            DB::table('users')->where('id', $usuario->id)->update(['permisos' => json_encode($permisos)]);
        }
    }
};
