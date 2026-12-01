<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VentaCorreccion extends Model
{
    use HasFactory;

    protected $table = 'ventas_correcciones';

    protected $fillable = [
        'id_venta',
        'id_usuario',
        'fecha_correccion',
        'motivo',
        'monto_anterior',
        'monto_nuevo',
        'diferencia',
        'resolucion_caja',
        'arqueo_caja_ajustado_id',
        'resumen_cambios',
    ];

    protected $casts = [
        'fecha_correccion' => 'datetime',
        'monto_anterior'   => 'decimal:2',
        'monto_nuevo'      => 'decimal:2',
        'diferencia'       => 'decimal:2',
        'resumen_cambios'  => 'array',
    ];

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'id_venta');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }

    public function arqueoAjustado()
    {
        return $this->belongsTo(ArqueoCaja::class, 'arqueo_caja_ajustado_id');
    }
}
