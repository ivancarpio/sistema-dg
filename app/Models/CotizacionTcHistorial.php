<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CotizacionTcHistorial extends Model
{
    use HasFactory;

    protected $table = 'cotizacion_tc_historial';

    protected $fillable = [
        'id_cotizacion',
        'moneda',
        'tasa_venta',
        'tasa_compra',
        'total_cotizado',
        'equivalente_opuesto',
        'fuente',
        'motivo',
        'id_usuario',
        'registrado_en',
    ];

    protected $casts = [
        'tasa_venta'          => 'decimal:4',
        'tasa_compra'         => 'decimal:4',
        'total_cotizado'      => 'decimal:2',
        'equivalente_opuesto' => 'decimal:2',
        'registrado_en'       => 'datetime',
    ];

    public function cotizacion()
    {
        return $this->belongsTo(Cotizacion::class, 'id_cotizacion');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario');
    }
}
