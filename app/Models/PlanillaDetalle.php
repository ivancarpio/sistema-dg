<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanillaDetalle extends Model
{
    use HasFactory;

    protected $table = 'planilla_detalles';

    protected $fillable = [
        'planilla_id',
        'empleado_id',
        'sueldo_base',
        'total_bonos',
        'total_descuentos',
        'total_adelantos',
        'liquido_pagable',
        'estado_pago',
        'fecha_pago',
        'origen_pago',
        'gasto_id',
        'nro_comprobante',
        'observacion',
    ];

    protected $casts = [
        'sueldo_base'      => 'decimal:2',
        'total_bonos'      => 'decimal:2',
        'total_descuentos' => 'decimal:2',
        'total_adelantos'  => 'decimal:2',
        'liquido_pagable'  => 'decimal:2',
        'fecha_pago'       => 'datetime',
    ];

    public function planilla()
    {
        return $this->belongsTo(Planilla::class, 'planilla_id');
    }

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function gasto()
    {
        return $this->belongsTo(Gasto::class, 'gasto_id');
    }

    public function movimientos()
    {
        return $this->hasMany(EmpleadoMovimiento::class, 'planilla_detalle_id');
    }

    public function esPagado(): bool
    {
        return $this->estado_pago === 'pagado';
    }
}
