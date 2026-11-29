<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Planilla extends Model
{
    use HasFactory;

    protected $table = 'planillas';

    protected $fillable = [
        'periodo_mes',
        'fecha_generacion',
        'estado',
        'total_sueldos_base',
        'total_bonos',
        'total_descuentos',
        'total_adelantos',
        'total_liquido_pagable',
        'user_id',
        'observaciones',
    ];

    protected $casts = [
        'fecha_generacion'      => 'datetime',
        'total_sueldos_base'    => 'decimal:2',
        'total_bonos'           => 'decimal:2',
        'total_descuentos'      => 'decimal:2',
        'total_adelantos'       => 'decimal:2',
        'total_liquido_pagable' => 'decimal:2',
    ];

    public function detalles()
    {
        return $this->hasMany(PlanillaDetalle::class, 'planilla_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function esCerrada(): bool
    {
        return $this->estado === 'cerrada';
    }
}
