<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            if (!Schema::hasColumn('movimientos', 'costo_unitario')) {
                $table->decimal('costo_unitario', 12, 2)->default(0)->nullable()->after('cantidad');
            }
            if (!Schema::hasColumn('movimientos', 'costo_total')) {
                $table->decimal('costo_total', 12, 2)->default(0)->nullable()->after('costo_unitario');
            }
            if (!Schema::hasColumn('movimientos', 'proveedor')) {
                $table->string('proveedor', 255)->nullable()->after('motivo');
            }
            if (!Schema::hasColumn('movimientos', 'id_cotizacion')) {
                $table->unsignedBigInteger('id_cotizacion')->nullable()->after('proveedor');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movimientos', function (Blueprint $table) {
            $cols = [];
            if (Schema::hasColumn('movimientos', 'id_cotizacion')) $cols[] = 'id_cotizacion';
            if (Schema::hasColumn('movimientos', 'proveedor')) $cols[] = 'proveedor';
            if (Schema::hasColumn('movimientos', 'costo_total')) $cols[] = 'costo_total';
            if (Schema::hasColumn('movimientos', 'costo_unitario')) $cols[] = 'costo_unitario';
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
