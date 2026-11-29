<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cotizacion extends Model
{
    use HasFactory;

    protected $table = 'cotizaciones';

    protected $fillable = [
        'numero_cotizacion',
        'fecha',
        'valida_hasta',
        'tipo_cotizacion',
        'id_cliente',
        'destinatario_nombre',
        'destinatario_empresa',
        'destinatario_nit',
        'destinatario_telefono',
        'destinatario_direccion',
        'moneda',
        'simbolo_moneda',
        'tasa_cambio_aplicada',
        'tasa_compra_referencia',
        'tc_fuente',
        'tc_fecha_referencia',
        'mostrar_equivalente',
        'subtotal',
        'descuento',
        'total',
        'condiciones',
        'observaciones',
        'estado',
        'id_usuario',
        'cotizacion_origen_id',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'valida_hasta' => 'date',
        'tasa_cambio_aplicada' => 'decimal:4',
        'tasa_compra_referencia' => 'decimal:4',
        'tc_fecha_referencia' => 'datetime',
        'mostrar_equivalente' => 'boolean',
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
    ];

    public function detalles()
    {
        return $this->hasMany(DetalleCotizacion::class, 'id_cotizacion');
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }

    public function historialTc()
    {
        return $this->hasMany(CotizacionTcHistorial::class, 'id_cotizacion')
            ->orderBy('registrado_en', 'desc')
            ->orderBy('id', 'desc');
    }

    public function cotizacionOrigen()
    {
        return $this->belongsTo(Cotizacion::class, 'cotizacion_origen_id');
    }

    public function recotizaciones()
    {
        return $this->hasMany(Cotizacion::class, 'cotizacion_origen_id');
    }

    /**
     * Evalúa cómo varió el tipo de cambio desde que se emitió la cotización vs hoy,
     * indicando si al negocio en Perú le conviene mantener el precio o recotizar.
     */
    public function analizarConvenienciaTcActual(?float $tasaVentaHoy): array
    {
        $tasaCotizada = floatval($this->tasa_cambio_aplicada ?? 0);
        $tasaHoy = floatval($tasaVentaHoy ?? 0);
        $total = floatval($this->total ?? 0);

        if ($tasaCotizada <= 0 || $tasaHoy <= 0) {
            return [
                'disponible'         => false,
                'estado'             => 'sin_datos',
                'etiqueta'           => 'Sin TC registrado',
                'clase'              => 'secondary',
                'conviene_mantener'  => null,
                'tasa_cotizada'      => $tasaCotizada,
                'tasa_hoy'           => $tasaHoy,
                'delta_bs'           => 0.0,
                'delta_pct'          => 0.0,
                'equiv_al_cotizar'   => null,
                'equiv_hoy'          => null,
                'diferencia_equiv'   => 0.0,
                'total_sugerido_hoy' => $total,
                'resumen'            => 'No hay suficiente información de tipo de cambio para comparar.',
            ];
        }

        $deltaBs = round($tasaHoy - $tasaCotizada, 4);
        $deltaPct = round(($deltaBs / $tasaCotizada) * 100, 2);

        if ($this->moneda === 'BOB') {
            $solesAlCotizar = round($total / $tasaCotizada, 2);
            $solesHoy = round($total / $tasaHoy, 2);
            $diffSoles = round($solesHoy - $solesAlCotizar, 2);
            $totalBsSugerido = round($solesAlCotizar * $tasaHoy, 2);

            if (abs($deltaBs) < 0.005) {
                $estado = 'sin_cambio';
                $etiqueta = 'TC vigente (= hoy)';
                $clase = 'info';
                $conviene = true;
                $resumen = 'El tipo de cambio de hoy coincide con el cotizado. Puedes mantener el precio actual.';
            } elseif ($deltaBs > 0) {
                $estado = 'recotizar';
                $etiqueta = 'Subió TC • Conviene Recotizar';
                $clase = 'danger';
                $conviene = false;
                $resumen = sprintf(
                    'El Sol subió (+Bs. %s). Si mantienes Bs. %s, hoy recibes S/ %s menos en Perú (equivaldría a S/ %s en vez de S/ %s). Precio actualizado sugerido: Bs. %s.',
                    number_format($deltaBs, 2),
                    number_format($total, 2),
                    number_format(abs($diffSoles), 2),
                    number_format($solesHoy, 2),
                    number_format($solesAlCotizar, 2),
                    number_format($totalBsSugerido, 2)
                );
            } else {
                $estado = 'favorable';
                $etiqueta = 'Bajó TC • Favorable Mantener';
                $clase = 'success';
                $conviene = true;
                $resumen = sprintf(
                    'El tipo de cambio bajó (-Bs. %s). Mantener Bs. %s te rinde +S/ %s adicionales en Perú (equivale hoy a S/ %s).',
                    number_format(abs($deltaBs), 2),
                    number_format($total, 2),
                    number_format(abs($diffSoles), 2),
                    number_format($solesHoy, 2)
                );
            }

            return [
                'disponible'         => true,
                'estado'             => $estado,
                'etiqueta'           => $etiqueta,
                'clase'              => $clase,
                'conviene_mantener'  => $conviene,
                'tasa_cotizada'      => $tasaCotizada,
                'tasa_hoy'           => $tasaHoy,
                'delta_bs'           => $deltaBs,
                'delta_pct'          => $deltaPct,
                'equiv_al_cotizar'   => $solesAlCotizar,
                'equiv_hoy'          => $solesHoy,
                'diferencia_equiv'   => $diffSoles,
                'simbolo_equiv'      => 'S/',
                'total_sugerido_hoy' => $totalBsSugerido,
                'simbolo_total'      => 'Bs.',
                'resumen'            => $resumen,
            ];
        }

        // Cotización en Soles (PEN)
        $bsAlCotizar = round($total * $tasaCotizada, 2);
        $bsHoy = round($total * $tasaHoy, 2);
        $diffBs = round($bsHoy - $bsAlCotizar, 2);

        if (abs($deltaBs) < 0.005) {
            $estado = 'sin_cambio';
            $etiqueta = 'TC vigente (= hoy)';
            $clase = 'info';
            $resumen = 'El tipo de cambio de hoy coincide con el día en que cotizaste en Soles.';
        } elseif ($deltaBs > 0) {
            $estado = 'favorable';
            $etiqueta = 'Soles protegido (Cliente +Bs.)';
            $clase = 'success';
            $resumen = sprintf(
                'Cotizada en Soles: mantienes íntegros tus S/ %s, aunque al cliente en Bolivia ahora le cuesta +Bs. %s más (Bs. %s vs Bs. %s).',
                number_format($total, 2),
                number_format(abs($diffBs), 2),
                number_format($bsHoy, 2),
                number_format($bsAlCotizar, 2)
            );
        } else {
            $estado = 'favorable';
            $etiqueta = 'Soles protegido (Cliente -Bs.)';
            $clase = 'success';
            $resumen = sprintf(
                'Cotizada en Soles: mantienes íntegros tus S/ %s y para el cliente en Bolivia ahora bajó a Bs. %s (-Bs. %s).',
                number_format($total, 2),
                number_format($bsHoy, 2),
                number_format(abs($diffBs), 2)
            );
        }

        return [
            'disponible'         => true,
            'estado'             => $estado,
            'etiqueta'           => $etiqueta,
            'clase'              => $clase,
            'conviene_mantener'  => true,
            'tasa_cotizada'      => $tasaCotizada,
            'tasa_hoy'           => $tasaHoy,
            'delta_bs'           => $deltaBs,
            'delta_pct'          => $deltaPct,
            'equiv_al_cotizar'   => $bsAlCotizar,
            'equiv_hoy'          => $bsHoy,
            'diferencia_equiv'   => $diffBs,
            'simbolo_equiv'      => 'Bs.',
            'total_sugerido_hoy' => $total,
            'simbolo_total'      => 'S/',
            'resumen'            => $resumen,
        ];
    }

    /**
     * Calcula el equivalente de un monto en la divisa opuesta usando la tasa de cambio guardada.
     */
    public function convertirAOtraMoneda(?float $monto = null): ?float
    {
        $monto = $monto ?? floatval($this->total);
        $tasa = floatval($this->tasa_cambio_aplicada ?? 0);
        if ($tasa <= 0) {
            return null;
        }

        if ($this->moneda === 'PEN') {
            return round($monto * $tasa, 2);
        }

        return round($monto / $tasa, 2);
    }

    public function simboloOtraMoneda(): string
    {
        return $this->moneda === 'PEN' ? 'Bs.' : 'S/';
    }

    /**
     * Formatea el número telefónico listo para https://wa.me/{numero}
     */
    public function telefonoWhatsApp(?string $codigoPaisDefecto = null): string
    {
        $limpio = preg_replace('/[^0-9]/', '', (string) $this->destinatario_telefono);
        if (empty($limpio)) {
            return '';
        }

        // Si ya incluye código internacional (ej. 519xxxxxxxx o 5917xxxxxxx)
        if (strlen($limpio) >= 10 && (str_starts_with($limpio, '51') || str_starts_with($limpio, '591'))) {
            return $limpio;
        }

        // Inferir si el número es de Perú (9 dígitos empezando en 9) o Bolivia (8 dígitos empezando en 6/7)
        if (strlen($limpio) === 9 && str_starts_with($limpio, '9')) {
            return '51' . $limpio;
        }
        if (strlen($limpio) === 8 && (str_starts_with($limpio, '6') || str_starts_with($limpio, '7'))) {
            return '591' . $limpio;
        }

        $prefijo = $codigoPaisDefecto ?: (Configuracion::paisOperacion() === 'PE' ? '51' : '591');
        return $prefijo . $limpio;
    }

    /**
     * Genera el mensaje formateado profesional para enviar por WhatsApp.
     */
    public function construirMensajeWhatsApp(array $empresa = []): string
    {
        $nombreEmpresa = $empresa['nombre'] ?? Configuracion::get('nombre_empresa', 'Distribuidora Guadalupe');
        $sim = $this->simbolo_moneda ?: ($this->moneda === 'PEN' ? 'S/' : 'Bs.');
        $fechaFmt = $this->fecha ? $this->fecha->format('d/m/Y') : now()->format('d/m/Y');
        $validaFmt = $this->valida_hasta ? $this->valida_hasta->format('d/m/Y') : null;

        $lineas = [];
        $lineas[] = "*{$nombreEmpresa}*";
        $lineas[] = "*COTIZACIÓN N° {$this->numero_cotizacion}*";
        $lineas[] = "Fecha: {$fechaFmt}" . ($validaFmt ? " | Válida hasta: {$validaFmt}" : "");
        $dest = $this->destinatario_empresa
            ? "{$this->destinatario_empresa} ({$this->destinatario_nombre})"
            : $this->destinatario_nombre;
        $lineas[] = ($this->tipo_cotizacion === 'tienda_externa' ? 'Tienda / Empresa: ' : 'Cliente: ') . $dest;
        $lineas[] = "";
        $lineas[] = "*DETALLE DE PRODUCTOS:*";

        foreach ($this->detalles as $idx => $det) {
            $cantFmt = fmod(floatval($det->cantidad), 1) == 0
                ? number_format($det->cantidad, 0)
                : number_format($det->cantidad, 2);
            $puFmt = number_format($det->precio_unitario, 2);
            $subFmt = number_format($det->subtotal, 2);
            $cod = $det->codigo_producto ? "[{$det->codigo_producto}] " : '';
            $lineas[] = ($idx + 1) . ". {$cod}{$det->nombre_producto}";
            $lineas[] = "   {$cantFmt} {$det->unidad_medida} x {$sim} {$puFmt} = *{$sim} {$subFmt}*";
        }

        $lineas[] = "";
        if (floatval($this->descuento) > 0) {
            $lineas[] = "Subtotal: {$sim} " . number_format($this->subtotal, 2);
            $lineas[] = "Descuento: -{$sim} " . number_format($this->descuento, 2);
        }
        $lineas[] = "*TOTAL COTIZADO: {$sim} " . number_format($this->total, 2) . "*";

        if (Configuracion::modalidadPeruActiva() && $this->mostrar_equivalente && ($equiv = $this->convertirAOtraMoneda()) !== null) {
            $simOtro = $this->simboloOtraMoneda();
            $tasa = number_format($this->tasa_cambio_aplicada, 2);
            $lineas[] = "Equivalente: *{$simOtro} " . number_format($equiv, 2) . "* (Tasa ref.: {$tasa})";
        }

        if ($this->condiciones) {
            $lineas[] = "";
            $lineas[] = "Condiciones: {$this->condiciones}";
        }
        if ($this->observaciones) {
            $lineas[] = "Nota: {$this->observaciones}";
        }

        $lineas[] = "";
        $lineas[] = "Quedamos atentos a su confirmación.";

        return implode("\n", $lineas);
    }
}
