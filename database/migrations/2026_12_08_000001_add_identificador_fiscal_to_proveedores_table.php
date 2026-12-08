<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('proveedores') && !Schema::hasColumn('proveedores', 'identificador_fiscal')) {
            Schema::table('proveedores', function (Blueprint $table) {
                $table->string('identificador_fiscal', 50)->nullable()->after('direccion');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('proveedores') && Schema::hasColumn('proveedores', 'identificador_fiscal')) {
            Schema::table('proveedores', function (Blueprint $table) {
                $table->dropColumn('identificador_fiscal');
            });
        }
    }
};
