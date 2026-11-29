<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmpleadoMovimiento extends Model
{
    use HasFactory;

    protected $table = 'empleado_movimientos';

    protected $fillable = [
        'empleado_id',
        'fecha',
        'periodo_mes',
        'tipo', // 'adelanto', 'bono', 'descuento'
        'monto',
        'motivo',
        'origen_pago', // 'gaveta', 'caja_chica', 'banco_qr', 'gerencia'
        'gasto_id',
        'planilla_detalle_id',
        'user_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'monto' => 'decimal:2',
    ];

    public function empleado()
    {
        return $this->belongsTo(Empleado::class, 'empleado_id');
    }

    public function gasto()
    {
        return $this->belongsTo(Gasto::class, 'gasto_id');
    }

    public function planillaDetalle()
    {
        return $this->belongsTo(PlanillaDetalle::class, 'planilla_detalle_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function estaLiquidado(): bool
    {
        return !empty($this->planilla_detalle_id);
    }
}
