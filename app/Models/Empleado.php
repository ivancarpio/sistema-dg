<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Empleado extends Model
{
    use HasFactory;

    protected $table = 'empleados';

    protected $fillable = [
        'user_id',
        'nombre_completo',
        'ci',
        'telefono',
        'cargo',
        'fecha_ingreso',
        'sueldo_base',
        'frecuencia_pago',
        'estado',
        'observacion',
    ];

    protected $casts = [
        'fecha_ingreso' => 'date',
        'sueldo_base'   => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function movimientos()
    {
        return $this->hasMany(EmpleadoMovimiento::class, 'empleado_id');
    }

    public function planillaDetalles()
    {
        return $this->hasMany(PlanillaDetalle::class, 'empleado_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }
}
