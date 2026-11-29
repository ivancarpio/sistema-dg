<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'ultima_conexion')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('ultima_conexion')->nullable()->after('permisos');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'ultima_conexion')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('ultima_conexion');
            });
        }
    }
};
