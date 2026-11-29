<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('configuracion_fiscal')) {
            Schema::create('configuracion_fiscal', function (Blueprint $table) {
                $table->id();
                $table->string('ruc', 11)->default('20123456789');
                $table->string('razon_social')->default('DISTRIBUIDORA GUADALUPE S.A.C.');
                $table->string('nombre_comercial')->nullable()->default('DISTRIBUIDORA GUADALUPE');
                $table->string('direccion_fiscal')->nullable()->default('Av. Principal 123 - Tacna, Perú');
                $table->string('ubigeo', 6)->nullable()->default('230101'); // Tacna
                $table->string('codigo_establecimiento', 4)->default('0000');
                $table->string('telefono', 50)->nullable()->default('987654321');
                $table->string('logo_path')->nullable();
                $table->string('regimen_tributario', 20)->default('NRUS'); // NRUS, RER, RMT, RG
                $table->string('moneda_simbolo', 10)->default('S/');
                $table->string('moneda_codigo', 10)->default('PEN');
                $table->boolean('aplica_igv')->default(false);
                $table->decimal('porcentaje_igv', 5, 2)->default(18.00);
                $table->boolean('permite_notas_venta')->default(true);
                $table->boolean('permite_boletas')->default(true);
                $table->boolean('permite_facturas')->default(false);
                $table->string('sunat_entorno', 20)->default('SIMULADO'); // SIMULADO, BETA, PRODUCCION
                $table->string('sunat_usuario_sol')->nullable()->default('MODDATOS');
                $table->text('sunat_clave_sol')->nullable();
                $table->string('certificado_path')->nullable();
                $table->text('certificado_clave')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_fiscal');
    }
};
