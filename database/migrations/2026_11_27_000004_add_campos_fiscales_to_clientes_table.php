<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            if (!Schema::hasColumn('clientes', 'tipo_documento_identidad')) {
                $table->string('tipo_documento_identidad', 5)->default('0')->after('nombre'); // 0=Varios/Sin Doc, 1=DNI, 6=RUC, 4=CE
            }
            if (!Schema::hasColumn('clientes', 'numero_documento')) {
                $table->string('numero_documento', 20)->nullable()->after('tipo_documento_identidad');
            }
            if (!Schema::hasColumn('clientes', 'razon_social')) {
                $table->string('razon_social', 255)->nullable()->after('numero_documento');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            foreach (['tipo_documento_identidad', 'numero_documento', 'razon_social'] as $col) {
                if (Schema::hasColumn('clientes', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
