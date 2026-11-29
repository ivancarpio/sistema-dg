<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Asegurar categoría "Sueldos y Planilla" en categorias_gasto
        if (Schema::hasTable('categorias_gasto')) {
            $existeCat = DB::table('categorias_gasto')->where('nombre', 'Sueldos y Planilla')->exists();
            if (!$existeCat) {
                DB::table('categorias_gasto')->insert([
                    'nombre'      => 'Sueldos y Planilla',
                    'icono'       => 'bi-people-fill',
                    'color'       => '#6366f1',
                    'descripcion' => 'Sueldos, adelantos y liquidación mensual de planilla de personal',
                    'activo'      => true,
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ]);
            }
        }

        // 2. Tabla empleados
        if (!Schema::hasTable('empleados')) {
            Schema::create('empleados', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('nombre_completo', 200);
                $table->string('ci', 50)->nullable();
                $table->string('telefono', 50)->nullable();
                $table->string('cargo', 100);
                $table->date('fecha_ingreso');
                $table->decimal('sueldo_base', 12, 2)->default(0.00);
                $table->enum('frecuencia_pago', ['mensual', 'quincenal'])->default('mensual');
                $table->enum('estado', ['activo', 'inactivo'])->default('activo');
                $table->text('observacion')->nullable();
                $table->timestamps();

                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
                $table->index('estado');
                $table->index('nombre_completo');
            });
        }

        // 3. Tabla planillas
        if (!Schema::hasTable('planillas')) {
            Schema::create('planillas', function (Blueprint $table) {
                $table->id();
                $table->string('periodo_mes', 7)->unique(); // Ej: '2026-11'
                $table->dateTime('fecha_generacion');
                $table->enum('estado', ['borrador', 'cerrada'])->default('borrador');
                $table->decimal('total_sueldos_base', 12, 2)->default(0.00);
                $table->decimal('total_bonos', 12, 2)->default(0.00);
                $table->decimal('total_descuentos', 12, 2)->default(0.00);
                $table->decimal('total_adelantos', 12, 2)->default(0.00);
                $table->decimal('total_liquido_pagable', 12, 2)->default(0.00);
                $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
                $table->text('observaciones')->nullable();
                $table->timestamps();

                $table->index('estado');
            });
        }

        // 4. Tabla planilla_detalles
        if (!Schema::hasTable('planilla_detalles')) {
            Schema::create('planilla_detalles', function (Blueprint $table) {
                $table->id();
                $table->foreignId('planilla_id')->constrained('planillas')->onDelete('cascade');
                $table->foreignId('empleado_id')->constrained('empleados')->onDelete('restrict');
                $table->decimal('sueldo_base', 12, 2)->default(0.00);
                $table->decimal('total_bonos', 12, 2)->default(0.00);
                $table->decimal('total_descuentos', 12, 2)->default(0.00);
                $table->decimal('total_adelantos', 12, 2)->default(0.00);
                $table->decimal('liquido_pagable', 12, 2)->default(0.00);
                $table->enum('estado_pago', ['pendiente', 'pagado'])->default('pendiente');
                $table->dateTime('fecha_pago')->nullable();
                $table->enum('origen_pago', ['gaveta', 'caja_chica', 'banco_qr', 'gerencia'])->nullable();
                $table->unsignedBigInteger('gasto_id')->nullable();
                $table->string('nro_comprobante', 100)->nullable();
                $table->text('observacion')->nullable();
                $table->timestamps();

                $table->foreign('gasto_id')->references('id')->on('gastos')->onDelete('set null');
                $table->unique(['planilla_id', 'empleado_id']);
                $table->index('estado_pago');
            });
        }

        // 5. Tabla empleado_movimientos (Adelantos, Bonos, Descuentos)
        if (!Schema::hasTable('empleado_movimientos')) {
            Schema::create('empleado_movimientos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empleado_id')->constrained('empleados')->onDelete('cascade');
                $table->date('fecha');
                $table->string('periodo_mes', 7); // 'YYYY-MM'
                $table->enum('tipo', ['adelanto', 'bono', 'descuento']);
                $table->decimal('monto', 12, 2);
                $table->string('motivo', 255);
                $table->enum('origen_pago', ['gaveta', 'caja_chica', 'banco_qr', 'gerencia'])->nullable();
                $table->unsignedBigInteger('gasto_id')->nullable();
                $table->unsignedBigInteger('planilla_detalle_id')->nullable();
                $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
                $table->timestamps();

                $table->foreign('gasto_id')->references('id')->on('gastos')->onDelete('set null');
                $table->foreign('planilla_detalle_id')->references('id')->on('planilla_detalles')->onDelete('set null');

                $table->index(['periodo_mes', 'tipo']);
                $table->index('empleado_id');
                $table->index('planilla_detalle_id');
            });
        }

        // 6. Asignar permiso 'rrhh' a usuarios que tengan 'arqueos' o 'reportes'
        if (Schema::hasTable('users')) {
            $usuarios = DB::table('users')->where('rol', '!=', 'admin')->get();
            foreach ($usuarios as $u) {
                $perms = is_string($u->permisos ?? null) ? json_decode($u->permisos, true) : [];
                if (!is_array($perms)) {
                    $perms = [];
                }
                if ((in_array('arqueos', $perms) || in_array('reportes', $perms)) && !in_array('rrhh', $perms)) {
                    $perms[] = 'rrhh';
                    DB::table('users')->where('id', $u->id)->update([
                        'permisos' => json_encode(array_values($perms)),
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('empleado_movimientos');
        Schema::dropIfExists('planilla_detalles');
        Schema::dropIfExists('planillas');
        Schema::dropIfExists('empleados');
    }
};
