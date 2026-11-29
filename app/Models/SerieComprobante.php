<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class SerieComprobante extends Model
{
    protected $table = 'series_comprobantes';
    protected $guarded = ['id'];

    protected $casts = [
        'correlativo_actual' => 'integer',
        'activo'             => 'boolean',
    ];

    /**
     * Mapeo estándar de Tipo de Comprobante a Serie por Defecto
     */
    public static array $seriesDefecto = [
        'T'  => ['serie' => 'T001', 'descripcion' => 'Nota de Venta'],
        '03' => ['serie' => 'B001', 'descripcion' => 'Boleta de Venta Electrónica'],
        '01' => ['serie' => 'F001', 'descripcion' => 'Factura Electrónica'],
        '07' => ['serie' => 'FC01', 'descripcion' => 'Nota de Crédito'],
    ];

    /**
     * Obtiene el siguiente correlativo garantizando concurrencia con lockForUpdate()
     * Retorna array: ['serie', 'correlativo', 'numero_completo']
     */
    public static function generarSiguiente(string $tipoDocumento): array
    {
        return DB::transaction(function () use ($tipoDocumento) {
            $tipo = strtoupper(trim($tipoDocumento));

            // Buscar la serie para este tipo de documento con bloqueo pesimista
            $registro = self::where('tipo_documento', $tipo)
                ->lockForUpdate()
                ->orderByDesc('activo')
                ->orderBy('id')
                ->first();

            if ($registro && !$registro->activo) {
                throw new \RuntimeException("La serie {$registro->serie} ({$registro->descripcion}) se encuentra desactivada en Configuración -> Facturación.");
            }

            // Si no existe ninguna serie para este tipo, auto-crear la serie por defecto
            if (!$registro) {
                $defecto = self::$seriesDefecto[$tipo] ?? ['serie' => 'T001', 'descripcion' => 'Comprobante'];
                
                // Si es Nota de Venta (T), intentar calibrar con el último número de notas SYS- existente
                $inicioCorrelativo = 0;
                if ($tipo === 'T') {
                    $maxVentas = DB::table('ventas')->max('id') ?? 0;
                    $inicioCorrelativo = intval($maxVentas);
                }

                $registro = self::create([
                    'tipo_documento'     => $tipo,
                    'serie'              => $defecto['serie'],
                    'correlativo_actual' => $inicioCorrelativo,
                    'descripcion'        => $defecto['descripcion'],
                    'activo'             => true,
                ]);
            }

            // Incrementar correlativo
            $registro->correlativo_actual += 1;
            $registro->save();

            $correlativo = $registro->correlativo_actual;
            $numeroCompleto = $registro->serie . '-' . str_pad($correlativo, 8, '0', STR_PAD_LEFT);

            return [
                'serie'           => $registro->serie,
                'correlativo'     => $correlativo,
                'numero_completo' => $numeroCompleto,
            ];
        });
    }

    /**
     * Inicializa las series maestras si la tabla está vacía.
     */
    public static function inicializarSeries(): void
    {
        foreach (self::$seriesDefecto as $tipo => $def) {
            self::firstOrCreate(
                ['tipo_documento' => $tipo],
                [
                    'serie'              => $def['serie'],
                    'correlativo_actual' => 0,
                    'descripcion'        => $def['descripcion'],
                    'activo'             => true,
                ]
            );
        }
    }
}
