<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('gastos_fijos_plantillas')) {
            Schema::create('gastos_fijos_plantillas', function (Blueprint $table) {
                $table->id();
                $table->string('nombre', 150);
                $table->foreignId('categoria_gasto_id')->constrained('categorias_gasto')->onDelete('restrict');
                $table->decimal('monto_estimado', 12, 2)->default(0.00);
                $table->unsignedTinyInteger('dia_vencimiento')->default(1);
                $table->enum('origen_pago_habitual', ['gaveta', 'caja_chica', 'banco_qr', 'gerencia'])->default('banco_qr');
                $table->boolean('activo')->default(true);
                $table->text('observacion')->nullable();
                $table->timestamps();

                $table->index('dia_vencimiento');
                $table->index('activo');
            });
        }

        if (Schema::hasTable('gastos') && !Schema::hasColumn('gastos', 'gasto_fijo_plantilla_id')) {
            Schema::table('gastos', function (Blueprint $table) {
                $table->foreignId('gasto_fijo_plantilla_id')
                    ->nullable()
                    ->after('categoria_gasto_id')
                    ->constrained('gastos_fijos_plantillas')
                    ->onDelete('set null');
                $table->index('gasto_fijo_plantilla_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('gastos') && Schema::hasColumn('gastos', 'gasto_fijo_plantilla_id')) {
            Schema::table('gastos', function (Blueprint $table) {
                $table->dropForeign(['gasto_fijo_plantilla_id']);
                $table->dropColumn('gasto_fijo_plantilla_id');
            });
        }

        Schema::dropIfExists('gastos_fijos_plantillas');
    }
};
