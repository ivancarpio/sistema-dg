<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Venta extends Model
{
    use HasFactory;

    protected $table = 'ventas';
    protected $primaryKey = 'id';
    public $timestamps = false;
    protected $guarded = ['id'];

    public function detalles()
    {
        return $this->hasMany(DetalleVenta::class, 'id_venta');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }

    public function clienteModel()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente');
    }

    public function clienteRelacionado()
    {
        return $this->belongsTo(Cliente::class, 'id_cliente');
    }

    public function usuarioAnulacion()
    {
        return $this->belongsTo(User::class, 'id_usuario_anulacion');
    }

    public function usuarioCorreccion()
    {
        return $this->belongsTo(User::class, 'id_usuario_correccion');
    }

    public function correcciones()
    {
        return $this->hasMany(VentaCorreccion::class, 'id_venta')->orderByDesc('fecha_correccion')->orderByDesc('id');
    }

    public function pagos()
    {
        return $this->hasMany(PagoVenta::class, 'id_venta');
    }

    /**
     * Venta original que fue anulada para dar origen a esta venta rehecha.
     */
    public function ventaOrigen()
    {
        return $this->belongsTo(Venta::class, 'venta_origen_id');
    }

    /**
     * Nueva venta que reemplazó a esta venta si fue anulada y rehecha.
     */
    public function ventaReemplazo()
    {
        return $this->hasOne(Venta::class, 'venta_origen_id');
    }

    /**
     * Comprobante oficial en el que fue consolidada esta nota de venta (si aplica).
     */
    public function comprobanteConsolidado()
    {
        return $this->belongsTo(Venta::class, 'comprobante_consolidado_id');
    }

    /**
     * Notas de venta que fueron consolidadas para generar este comprobante oficial.
     */
    public function notasConsolidadas()
    {
        return $this->hasMany(Venta::class, 'comprobante_consolidado_id');
    }

    /**
     * Movimientos de caja vinculados (ej. egreso por devolución si el monto bajó).
     */
    public function movimientosCaja()
    {
        return $this->hasMany(MovimientoCaja::class, 'id_venta');
    }

    /**
     * Determina si este registro es un comprobante electrónico SUNAT (Boleta o Factura).
     */
    public function getEsComprobanteElectronicoAttribute(): bool
    {
        return in_array($this->tipo_documento, ['03', '01', '07']);
    }

    public function getEsFacturaAttribute(): bool
    {
        return $this->tipo_documento === '01';
    }

    public function getEsBoletaAttribute(): bool
    {
        return $this->tipo_documento === '03';
    }

    public function getEsNotaVentaAttribute(): bool
    {
        return $this->tipo_documento === 'T' || empty($this->tipo_documento);
    }

    public function getNombreTipoDocumentoAttribute(): string
    {
        return match ($this->tipo_documento) {
            '01' => 'Factura Electrónica',
            '03' => 'Boleta de Venta Electrónica',
            '07' => 'Nota de Crédito Electrónica',
            default => 'Nota de Venta',
        };
    }

    public function getCodigoTipoDocumentoAttribute(): string
    {
        return $this->tipo_documento ?: 'T';
    }

    /**
     * Identificador visual único del comprobante (Serie-Correlativo o Nota de Venta)
     */
    public function getNumeroIdentificadorAttribute(): string
    {
        if (!empty($this->numero_completo)) {
            return $this->numeroSinCerosIniciales($this->numero_completo);
        }
        if (!empty($this->numero_nota)) {
            return $this->numeroSinCerosIniciales($this->numero_nota);
        }
        return 'SYS-' . str_pad($this->id, 6, '0', STR_PAD_LEFT);
    }

    private function numeroSinCerosIniciales(string $numero): string
    {
        return preg_replace_callback('/^([A-Z0-9]{4,10})-0*(\d+)$/i', fn ($partes) => $partes[1] . '-' . (int) $partes[2], $numero);
    }

    /**
     * Scope para excluir notas de venta internas que ya fueron consolidadas en una Boleta o Factura
     * (evita doble contabilización en totales de ventas, reportes, dashboard y deuda de clientes).
     */
    public function scopeNoConsolidadas($query)
    {
        return $query->whereNull('comprobante_consolidado_id');
    }

    /**
     * Retorna información para el badge de estado SUNAT
     */
    public function getSunatBadgeInfoAttribute(): array
    {
        $estado = strtoupper($this->estado_sunat ?? 'NO_APLICA');

        return match ($estado) {
            'ACEPTADO' => [
                'label' => 'Aprobado por SUNAT',
                'texto' => 'Aprobado por SUNAT',
                'class' => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25',
                'icon'  => 'bi-check-circle-fill',
                'color' => '#10b981',
            ],
            'PENDIENTE' => [
                'label' => 'Pendiente envío SUNAT',
                'texto' => 'Pendiente SUNAT',
                'class' => 'bg-warning bg-opacity-10 text-warning-emphasis border border-warning border-opacity-25',
                'icon'  => 'bi-hourglass-split',
                'color' => '#f59e0b',
            ],
            'RECHAZADO' => [
                'label' => 'Rechazado por SUNAT',
                'texto' => 'Rechazado SUNAT',
                'class' => 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25',
                'icon'  => 'bi-x-circle-fill',
                'color' => '#ef4444',
            ],
            'ANULADO' => [
                'label' => 'Anulado en SUNAT',
                'texto' => 'Anulado SUNAT',
                'class' => 'bg-dark bg-opacity-10 text-dark border border-secondary border-opacity-25',
                'icon'  => 'bi-slash-circle',
                'color' => '#6b7280',
            ],
            default => [
                'label' => 'Nota Interna',
                'texto' => 'Nota Interna',
                'class' => 'bg-light text-secondary border border-secondary border-opacity-25',
                'icon'  => 'bi-receipt',
                'color' => '#64748b',
            ],
        };
    }

    /**
     * Retorna el método de pago legible para notas/PDFs respetando si una venta a crédito ya fue saldada.
     */
    public function getMetodoPagoLegibleAttribute(): string
    {
        if ($this->metodo_pago === 'Por Pagar') {
            if (floatval($this->saldo_pendiente ?? 0) > 0) {
                return 'VENTA A CRÉDITO (PENDIENTE)';
            }
            $real = strtoupper($this->metodo_cobro_real);
            return ($real === 'POR PAGAR') ? 'CRÉDITO SALDADO' : "CRÉDITO SALDADO ({$real})";
        }

        if ($this->metodo_pago === 'QR') {
            return 'QR SIMPLE / TRANSFERENCIA';
        }

        return strtoupper($this->metodo_pago ?: 'EFECTIVO');
    }

    /**
     * Retorna la condición + método de pago real para tickets/facturas sin contradicciones ("CONTADO (POR PAGAR)").
     */
    public function getCondicionPagoLegibleAttribute(): string
    {
        if ($this->metodo_pago === 'Por Pagar') {
            if (floatval($this->saldo_pendiente ?? 0) > 0) {
                return 'CRÉDITO (POR PAGAR)';
            }
            $real = strtoupper($this->metodo_cobro_real);
            return ($real === 'POR PAGAR') ? 'CRÉDITO SALDADO' : "PAGADO ({$real})";
        }

        $cond = strtoupper($this->condicion_pago ?: 'CONTADO');
        $met  = strtoupper($this->metodo_pago ?: 'EFECTIVO');
        return "{$cond} ({$met})";
    }

    /**
     * Retorna el método real con el que se cobró el dinero.
     * Si la venta nació como "Por Pagar" pero ya se registraron abonos/pagos,
     * devuelve el método de los abonos (ej: 'QR', 'Efectivo' o 'Mixto').
     */
    public function getMetodoCobroRealAttribute(): string
    {
        if ($this->metodo_pago !== 'Por Pagar') {
            return $this->metodo_pago ?: 'Efectivo';
        }

        $metodos = collect();

        // 1. Revisar si tuvo adelanto registrado que no esté en pagos
        $adelanto = floatval($this->monto_adelanto ?? 0);
        $pagos = $this->relationLoaded('pagos') ? $this->pagos : $this->pagos()->get();
        $totalEnPagos = $pagos->sum('monto');
        $montoPagado = floatval($this->monto_pagado ?? 0);

        if (!empty($this->metodo_adelanto) && ($adelanto > 0 || ($montoPagado - $totalEnPagos) > 0.009)) {
            $metodos->push($this->metodo_adelanto);
        }

        // 2. Revisar métodos de los abonos en pagos_ventas
        foreach ($pagos as $p) {
            if (!empty($p->metodo_pago)) {
                $metodos->push($p->metodo_pago);
            }
        }

        $metodosUnicos = $metodos->filter()->unique()->values();

        if ($metodosUnicos->count() === 1) {
            return $metodosUnicos->first();
        } elseif ($metodosUnicos->count() > 1) {
            return 'Mixto (' . $metodosUnicos->implode('/') . ')';
        }

        return 'Por Pagar';
    }

    /**
     * Determina si la venta ya no tiene deuda pendiente.
     */
    public function getEstaAlDiaAttribute(): bool
    {
        return floatval($this->saldo_pendiente ?? 0) <= 0.00;
    }
}
