<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GastoFijoPlantilla extends Model
{
    use HasFactory;

    protected $table = 'gastos_fijos_plantillas';

    protected $fillable = [
        'nombre',
        'categoria_gasto_id',
        'monto_estimado',
        'dia_vencimiento',
        'origen_pago_habitual',
        'activo',
        'observacion',
    ];

    protected $casts = [
        'monto_estimado'   => 'decimal:2',
        'dia_vencimiento'  => 'integer',
        'activo'           => 'boolean',
    ];

    public function categoria()
    {
        return $this->belongsTo(CategoriaGasto::class, 'categoria_gasto_id');
    }

    public function gastos()
    {
        return $this->hasMany(Gasto::class, 'gasto_fijo_plantilla_id');
    }

    /**
     * Scope para plantillas activas
     */
    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }
}
