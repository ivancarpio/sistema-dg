<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            if (!Schema::hasColumn('ventas', 'fue_corregida')) {
                $table->boolean('fue_corregida')->default(false)->after('estado');
            }
            if (!Schema::hasColumn('ventas', 'correcciones_count')) {
                $table->unsignedInteger('correcciones_count')->default(0)->after('fue_corregida');
            }
            if (!Schema::hasColumn('ventas', 'id_usuario_correccion')) {
                $table->unsignedBigInteger('id_usuario_correccion')->nullable()->after('correcciones_count');
            }
            if (!Schema::hasColumn('ventas', 'fecha_correccion')) {
                $table->dateTime('fecha_correccion')->nullable()->after('id_usuario_correccion');
            }
            if (!Schema::hasColumn('ventas', 'motivo_correccion')) {
                $table->string('motivo_correccion', 500)->nullable()->after('fecha_correccion');
            }
            if (!Schema::hasColumn('ventas', 'monto_anterior_correccion')) {
                $table->decimal('monto_anterior_correccion', 10, 2)->nullable()->after('motivo_correccion');
            }
        });

        if (!Schema::hasTable('ventas_correcciones')) {
            Schema::create('ventas_correcciones', function (Blueprint $table) {
                $table->id();
                $table->integer('id_venta');
                $table->unsignedBigInteger('id_usuario')->nullable();
                $table->dateTime('fecha_correccion');
                $table->text('motivo');
                $table->decimal('monto_anterior', 10, 2)->default(0.00);
                $table->decimal('monto_nuevo', 10, 2)->default(0.00);
                $table->decimal('diferencia', 10, 2)->default(0.00);
                $table->string('resolucion_caja', 50)->nullable();
                $table->unsignedBigInteger('arqueo_caja_ajustado_id')->nullable();
                $table->longText('resumen_cambios')->nullable();
                $table->timestamps();

                $table->index('id_venta');
                $table->foreign('id_venta')->references('id')->on('ventas')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ventas_correcciones');

        Schema::table('ventas', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('ventas', 'fue_corregida') ? 'fue_corregida' : null,
                Schema::hasColumn('ventas', 'correcciones_count') ? 'correcciones_count' : null,
                Schema::hasColumn('ventas', 'id_usuario_correccion') ? 'id_usuario_correccion' : null,
                Schema::hasColumn('ventas', 'fecha_correccion') ? 'fecha_correccion' : null,
                Schema::hasColumn('ventas', 'motivo_correccion') ? 'motivo_correccion' : null,
                Schema::hasColumn('ventas', 'monto_anterior_correccion') ? 'monto_anterior_correccion' : null,
            ]);
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
