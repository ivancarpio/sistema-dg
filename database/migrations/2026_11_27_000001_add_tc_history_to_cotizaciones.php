<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cotizaciones', function (Blueprint $table) {
            if (!Schema::hasColumn('cotizaciones', 'tasa_compra_referencia')) {
                $table->decimal('tasa_compra_referencia', 10, 4)->nullable()->after('tasa_cambio_aplicada');
            }
            if (!Schema::hasColumn('cotizaciones', 'tc_fuente')) {
                $table->string('tc_fuente', 60)->nullable()->after('tasa_compra_referencia');
            }
            if (!Schema::hasColumn('cotizaciones', 'tc_fecha_referencia')) {
                $table->dateTime('tc_fecha_referencia')->nullable()->after('tc_fuente');
            }
            if (!Schema::hasColumn('cotizaciones', 'cotizacion_origen_id')) {
                $table->unsignedBigInteger('cotizacion_origen_id')->nullable()->after('id_usuario');
                $table->foreign('cotizacion_origen_id')
                    ->references('id')
                    ->on('cotizaciones')
                    ->nullOnDelete();
            }
        });

        if (!Schema::hasTable('cotizacion_tc_historial')) {
            Schema::create('cotizacion_tc_historial', function (Blueprint $table) {
                $table->id();
                $table->foreignId('id_cotizacion')->constrained('cotizaciones')->cascadeOnDelete();
                $table->string('moneda', 10)->default('BOB');
                $table->decimal('tasa_venta', 10, 4);
                $table->decimal('tasa_compra', 10, 4)->nullable();
                $table->decimal('total_cotizado', 12, 2)->default(0);
                $table->decimal('equivalente_opuesto', 12, 2)->nullable();
                $table->string('fuente', 60)->default('Ragnar Capital');
                $table->string('motivo', 140)->default('Cotización inicial');
                $table->foreignId('id_usuario')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('registrado_en');
                $table->timestamps();

                $table->index(['id_cotizacion', 'registrado_en']);
                $table->index('registrado_en');
            });
        }

        // Respaldar historial inicial para cotizaciones ya existentes sin perder datos
        try {
            $existentes = DB::table('cotizaciones')->get();
            foreach ($existentes as $cot) {
                $tcFecha = $cot->tc_fecha_referencia ?? $cot->fecha ?? $cot->created_at ?? now();
                $tasaVenta = floatval($cot->tasa_cambio_aplicada ?? 0);

                if (empty($cot->tc_fecha_referencia) || empty($cot->tc_fuente)) {
                    DB::table('cotizaciones')->where('id', $cot->id)->update([
                        'tc_fecha_referencia' => $tcFecha,
                        'tc_fuente' => $cot->tc_fuente ?: 'Ragnar Capital / Sistema',
                    ]);
                }

                if ($tasaVenta > 0) {
                    $yaTieneHistorial = DB::table('cotizacion_tc_historial')
                        ->where('id_cotizacion', $cot->id)
                        ->exists();

                    if (!$yaTieneHistorial) {
                        $total = floatval($cot->total ?? 0);
                        $equiv = $cot->moneda === 'PEN'
                            ? round($total * $tasaVenta, 2)
                            : round($total / $tasaVenta, 2);

                        DB::table('cotizacion_tc_historial')->insert([
                            'id_cotizacion'       => $cot->id,
                            'moneda'              => $cot->moneda ?? 'BOB',
                            'tasa_venta'          => $tasaVenta,
                            'tasa_compra'         => $cot->tasa_compra_referencia,
                            'total_cotizado'      => $total,
                            'equivalente_opuesto' => $equiv,
                            'fuente'              => $cot->tc_fuente ?: 'Ragnar Capital / Sistema',
                            'motivo'              => 'Registro histórico de cotización',
                            'id_usuario'          => $cot->id_usuario,
                            'registrado_en'       => $tcFecha,
                            'created_at'          => now(),
                            'updated_at'          => now(),
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // No bloquear migración si la tabla aún está vacía
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cotizacion_tc_historial');

        Schema::table('cotizaciones', function (Blueprint $table) {
            if (Schema::hasColumn('cotizaciones', 'cotizacion_origen_id')) {
                $table->dropForeign(['cotizacion_origen_id']);
                $table->dropColumn('cotizacion_origen_id');
            }
            foreach (['tc_fecha_referencia', 'tc_fuente', 'tasa_compra_referencia'] as $col) {
                if (Schema::hasColumn('cotizaciones', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
