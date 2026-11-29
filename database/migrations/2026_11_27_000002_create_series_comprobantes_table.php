<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('series_comprobantes')) {
            Schema::create('series_comprobantes', function (Blueprint $table) {
                $table->id();
                $table->string('tipo_documento', 5); // T = Nota de Venta, 03 = Boleta, 01 = Factura, 07 = Nota de Crédito
                $table->string('serie', 10)->unique(); // T001, B001, F001, etc.
                $table->unsignedInteger('correlativo_actual')->default(0);
                $table->string('descripcion', 100)->nullable();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('series_comprobantes');
    }
};
