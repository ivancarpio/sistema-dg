<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            if (!Schema::hasColumn('ventas', 'tipo_documento')) {
                $table->string('tipo_documento', 5)->default('T')->after('numero_nota'); // T, 03, 01
            }
            if (!Schema::hasColumn('ventas', 'serie')) {
                $table->string('serie', 10)->nullable()->after('tipo_documento');
            }
            if (!Schema::hasColumn('ventas', 'correlativo')) {
                $table->unsignedInteger('correlativo')->nullable()->after('serie');
            }
            if (!Schema::hasColumn('ventas', 'numero_completo')) {
                $table->string('numero_completo', 50)->nullable()->after('correlativo'); // B001-00000001
            }
            if (!Schema::hasColumn('ventas', 'condicion_pago')) {
                $table->string('condicion_pago', 20)->default('CONTADO')->after('metodo_pago'); // CONTADO, CREDITO
            }
            if (!Schema::hasColumn('ventas', 'subtotal_gravado')) {
                $table->decimal('subtotal_gravado', 12, 2)->default(0.00)->after('total');
            }
            if (!Schema::hasColumn('ventas', 'subtotal_exonerado')) {
                $table->decimal('subtotal_exonerado', 12, 2)->default(0.00)->after('subtotal_gravado');
            }
            if (!Schema::hasColumn('ventas', 'subtotal_inafecto')) {
                $table->decimal('subtotal_inafecto', 12, 2)->default(0.00)->after('subtotal_exonerado');
            }
            if (!Schema::hasColumn('ventas', 'igv')) {
                $table->decimal('igv', 12, 2)->default(0.00)->after('subtotal_inafecto');
            }
            if (!Schema::hasColumn('ventas', 'descuento')) {
                $table->decimal('descuento', 12, 2)->default(0.00)->after('igv');
            }
            if (!Schema::hasColumn('ventas', 'estado_sunat')) {
                $table->string('estado_sunat', 30)->default('NO_APLICA')->after('estado'); // NO_APLICA, PENDIENTE, ACEPTADO, RECHAZADO, ANULADO
            }
            if (!Schema::hasColumn('ventas', 'sunat_codigo_respuesta')) {
                $table->string('sunat_codigo_respuesta', 20)->nullable()->after('estado_sunat');
            }
            if (!Schema::hasColumn('ventas', 'sunat_mensaje_respuesta')) {
                $table->text('sunat_mensaje_respuesta')->nullable()->after('sunat_codigo_respuesta');
            }
            if (!Schema::hasColumn('ventas', 'hash_cpe')) {
                $table->string('hash_cpe', 255)->nullable()->after('sunat_mensaje_respuesta');
            }
            if (!Schema::hasColumn('ventas', 'qr_data')) {
                $table->text('qr_data')->nullable()->after('hash_cpe');
            }
            if (!Schema::hasColumn('ventas', 'xml_path')) {
                $table->string('xml_path', 255)->nullable()->after('qr_data');
            }
            if (!Schema::hasColumn('ventas', 'cdr_path')) {
                $table->string('cdr_path', 255)->nullable()->after('xml_path');
            }
            if (!Schema::hasColumn('ventas', 'fecha_envio_sunat')) {
                $table->dateTime('fecha_envio_sunat')->nullable()->after('cdr_path');
            }
            if (!Schema::hasColumn('ventas', 'comprobante_consolidado_id')) {
                $table->unsignedInteger('comprobante_consolidado_id')->nullable()->after('fecha_envio_sunat');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $cols = [
                'tipo_documento', 'serie', 'correlativo', 'numero_completo',
                'condicion_pago', 'subtotal_gravado', 'subtotal_exonerado',
                'subtotal_inafecto', 'igv', 'descuento', 'estado_sunat',
                'sunat_codigo_respuesta', 'sunat_mensaje_respuesta',
                'hash_cpe', 'qr_data', 'xml_path', 'cdr_path',
                'fecha_envio_sunat', 'comprobante_consolidado_id'
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('ventas', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
