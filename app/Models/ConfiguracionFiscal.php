<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class ConfiguracionFiscal extends Model
{
    protected $table = 'configuracion_fiscal';
    protected $guarded = ['id'];

    protected $casts = [
        'aplica_igv'          => 'boolean',
        'porcentaje_igv'      => 'decimal:2',
        'permite_notas_venta' => 'boolean',
        'permite_boletas'     => 'boolean',
        'permite_facturas'    => 'boolean',
    ];

    private static ?self $instanciaCache = null;

    /**
     * Retorna la configuración fiscal activa (crea una por defecto si no existe).
     */
    public static function datos(): self
    {
        if (self::$instanciaCache !== null) {
            return self::$instanciaCache;
        }

        $config = self::first();

        if (!$config) {
            $nombreEmp = Configuracion::get('nombre_empresa', 'DISTRIBUIDORA GUADALUPE');
            $dirEmp    = Configuracion::get('direccion_empresa', '');
            $telEmp    = Configuracion::get('telefono_empresa', '');
            $nitEmp    = Configuracion::get('nit_empresa', '');
            $simEmp    = Configuracion::monedaSimbolo();
            $codEmp    = Configuracion::monedaPrincipal();

            $config = self::create([
                'ruc'                   => (strlen((string)$nitEmp) === 11 && ctype_digit((string)$nitEmp)) ? $nitEmp : '20123456789',
                'razon_social'          => strtoupper($nombreEmp ?: 'DISTRIBUIDORA GUADALUPE'),
                'nombre_comercial'      => $nombreEmp ?: 'DISTRIBUIDORA GUADALUPE',
                'direccion_fiscal'      => $dirEmp ?: 'Av. Principal',
                'ubigeo'                => '230101',
                'codigo_establecimiento'=> '0000',
                'telefono'              => $telEmp ?: '',
                'regimen_tributario'    => 'NRUS',
                'moneda_simbolo'        => $simEmp,
                'moneda_codigo'         => $codEmp,
                'aplica_igv'            => false,
                'porcentaje_igv'        => 18.00,
                'permite_notas_venta'   => true,
                'permite_boletas'       => true,
                'permite_facturas'      => false,
                'sunat_entorno'         => 'SIMULADO',
                'sunat_usuario_sol'     => 'MODDATOS',
                'sunat_clave_sol'       => 'moddatos',
            ]);
        } else {
            // Reemplazar valores ficticios iniciales con los datos reales de Configuracion del negocio
            $changed = false;
            if ($config->direccion_fiscal === 'Av. Principal 123 - Tacna, Perú') {
                $dirReal = Configuracion::get('direccion_empresa');
                if (!empty($dirReal)) {
                    $config->direccion_fiscal = $dirReal;
                    $changed = true;
                }
            }
            if ($config->telefono === '987654321') {
                $telReal = Configuracion::get('telefono_empresa');
                if (!empty($telReal)) {
                    $config->telefono = $telReal;
                    $changed = true;
                }
            }
            if ($changed) {
                $config->save();
            }
        }

        self::$instanciaCache = $config;
        return $config;
    }

    public static function limpiarCache(): void
    {
        self::$instanciaCache = null;
    }

    public function esModoSimulado(): bool
    {
        return strtoupper($this->sunat_entorno) === 'SIMULADO';
    }

    public function esModoBeta(): bool
    {
        return strtoupper($this->sunat_entorno) === 'BETA';
    }

    public function esModoProduccion(): bool
    {
        return strtoupper($this->sunat_entorno) === 'PRODUCCION';
    }

    /**
     * Calcula los montos gravado e IGV según la bandera aplica_igv
     */
    public function calcularDesglose(float $total, float $descuento = 0.0): array
    {
        $totalNeto = max(0, $total - $descuento);

        if ($this->aplica_igv) {
            $tasa = 1 + ($this->porcentaje_igv / 100);
            $gravado = round($totalNeto / $tasa, 2);
            $igv = round($totalNeto - $gravado, 2);
            $exonerado = 0.0;
        } else {
            // Regímenes NRUS / Exonerado sin desglose tributario
            $gravado = 0.0;
            $igv = 0.0;
            $exonerado = round($totalNeto, 2);
        }

        return [
            'total'             => round($totalNeto, 2),
            'descuento'         => round($descuento, 2),
            'subtotal_gravado'  => $gravado,
            'subtotal_exonerado'=> $exonerado,
            'subtotal_inafecto' => 0.00,
            'igv'               => $igv,
        ];
    }

    /**
     * Convierte un monto numérico a su representación en letras en español
     */
    public static function montoEnLetras(float $monto, string $moneda = 'SOLES'): string
    {
        $monto = round($monto, 2);
        $enteros = (int) floor($monto);
        $centavos = (int) round(($monto - $enteros) * 100);
        $centavosStr = str_pad((string)$centavos, 2, '0', STR_PAD_RIGHT);

        $unidades = ['', 'uno', 'dos', 'tres', 'cuatro', 'cinco', 'seis', 'siete', 'ocho', 'nueve'];
        $especiales = [
            11 => 'once', 12 => 'doce', 13 => 'trece', 14 => 'catorce', 15 => 'quince',
            16 => 'dieciséis', 17 => 'diecisiete', 18 => 'dieciocho', 19 => 'diecinueve',
            20 => 'veinte', 21 => 'veintiuno', 22 => 'veintidós', 23 => 'veintitrés', 24 => 'veinticuatro',
            25 => 'veinticinco', 26 => 'veintiséis', 27 => 'veintisiete', 28 => 'veintiocho', 29 => 'veintinueve'
        ];
        $decenas = ['', 'diez', 'veinte', 'treinta', 'cuarenta', 'cincuenta', 'sesenta', 'setenta', 'ochenta', 'noventa'];
        $centenas = [
            '', 'cien', 'doscientos', 'trescientos', 'cuatrocientos', 'quinientos',
            'seiscientos', 'setecientos', 'ochocientos', 'novecientos'
        ];

        $convertirSeccion = function(int $n) use (&$convertirSeccion, $unidades, $especiales, $decenas, $centenas): string {
            if ($n === 0) return '';
            if ($n === 100) return 'cien';
            if ($n > 100 && $n < 200) {
                return 'ciento ' . $convertirSeccion($n - 100);
            }
            if ($n >= 200 && $n <= 999) {
                $c = (int) floor($n / 100);
                $resto = $n % 100;
                return $centenas[$c] . ($resto > 0 ? ' ' . $convertirSeccion($resto) : '');
            }
            if (isset($especiales[$n])) return $especiales[$n];
            if ($n >= 10 && $n <= 99) {
                $d = (int) floor($n / 10);
                $u = $n % 10;
                return $decenas[$d] . ($u > 0 ? ' y ' . $unidades[$u] : '');
            }
            if ($n < 10) return $unidades[$n];
            return (string)$n;
        };

        if ($enteros === 0) {
            $textoEnteros = 'cero';
        } elseif ($enteros === 1) {
            $textoEnteros = 'un';
        } elseif ($enteros < 1000) {
            $textoEnteros = $convertirSeccion($enteros);
        } elseif ($enteros < 1000000) {
            $miles = (int) floor($enteros / 1000);
            $resto = $enteros % 1000;
            $textoMiles = ($miles === 1) ? 'mil' : ($convertirSeccion($miles) . ' mil');
            $textoEnteros = $textoMiles . ($resto > 0 ? ' ' . $convertirSeccion($resto) : '');
        } else {
            $millones = (int) floor($enteros / 1000000);
            $resto = $enteros % 1000000;
            $textoMillones = ($millones === 1) ? 'un millón' : ($convertirSeccion($millones) . ' millones');
            $textoEnteros = $textoMillones . ($resto > 0 ? ' ' . self::montoEnLetras($resto, '') : '');
        }

        $textoEnteros = trim(preg_replace('/\s+/', ' ', $textoEnteros));
        return trim("{$textoEnteros} con {$centavosStr}/100 {$moneda}");
    }
}
