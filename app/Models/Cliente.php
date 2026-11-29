<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected $fillable = [
        'nombre',
        'tipo_documento_identidad',
        'numero_documento',
        'razon_social',
        'telefono',
        'ci_nit',
        'direccion',
        'email',
        'saldo_favor',
        'notas',
    ];

    public function getDocumentoIdentidadFormateadoAttribute(): string
    {
        $num = $this->numero_documento ?: $this->ci_nit;
        if (empty($num)) return 'Sin Doc.';

        if (!Configuracion::modalidadPeruActiva()) {
            return "CI/NIT: {$num}";
        }

        $tipo = match ($this->tipo_documento_identidad) {
            '1' => 'DNI',
            '6' => 'RUC',
            '4' => 'CE',
            default => 'DOC',
        };

        return "{$tipo}: {$num}";
    }

    public function getNombreORazonSocialAttribute(): string
    {
        return $this->razon_social ?: $this->nombre;
    }

    protected $casts = [
        'saldo_favor' => 'decimal:2',
    ];

    public function ventas()
    {
        return $this->hasMany(Venta::class, 'id_cliente');
    }

    public function getTotalCompradoAttribute(): float
    {
        return (float) $this->ventas()
            ->where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->sum('total');
    }

    public function getSaldoPendienteTotalAttribute(): float
    {
        return (float) $this->ventas()
            ->where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->where('saldo_pendiente', '>', 0)
            ->sum('saldo_pendiente');
    }

    public function pagos()
    {
        return $this->hasMany(PagoVenta::class, 'id_cliente')
            ->whereHas('venta', function ($q) {
                $q->where('estado', '!=', 'Anulada');
            });
    }

    public function getCantidadComprasAttribute(): int
    {
        return $this->ventas()
            ->where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->count();
    }
}
