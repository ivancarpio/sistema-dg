<?php

namespace App\Services;

use App\Models\CambioPrecio;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionPrecios
{
    public const CAMPOS = [
        'precio_venta' => 'Ocasional por unidad',
        'precio_cliente' => 'Regular por unidad',
        'precio_venta_secundario' => 'Ocasional por empaque',
        'precio_cliente_secundario' => 'Regular por empaque',
    ];

    public const MAXIMO = 99999999.99;

    public function cambio(Producto $producto, string $campo, mixed $valor): ?array
    {
        $etiqueta = self::CAMPOS[$campo];
        if (!is_numeric($valor) || !is_finite((float) $valor) || $valor < 0 || $valor > self::MAXIMO) {
            throw ValidationException::withMessages(['precios' => "{$producto->codigo}: ingresa un precio válido para {$etiqueta}."]);
        }

        $nuevo = round((float) $valor, 2);
        $anterior = $producto->{$campo};
        if ($anterior === $nuevo) {
            return null;
        }

        if (str_ends_with($campo, '_secundario') && (!$producto->id_unidad_secundaria || $nuevo <= 0)) {
            throw ValidationException::withMessages(['precios' => "{$producto->codigo}: el precio por empaque requiere una segunda unidad configurada y un importe mayor a cero."]);
        }
        if ($campo === 'precio_cliente' && $nuevo <= 0) {
            throw ValidationException::withMessages(['precios' => "{$producto->codigo}: el precio regular debe ser mayor a cero."]);
        }

        return [
            'id' => $producto->id,
            'codigo' => $producto->codigo,
            'nombre' => $producto->nombre,
            'campo' => $campo,
            'tarifa' => $etiqueta,
            'anterior' => $anterior,
            'nuevo' => $nuevo,
            'unidad' => str_ends_with($campo, '_secundario') ? $producto->id_unidad_secundaria : $producto->id_unidad,
        ];
    }

    public function aplicar(array $cambios, User $usuario, string $metodo, ?string $motivo): int
    {
        return DB::transaction(function () use ($cambios, $usuario, $metodo, $motivo) {
            $grupos = collect($cambios)->groupBy('id')->sortKeys(SORT_NUMERIC);
            foreach ($grupos as $id => $grupo) {
                $producto = Producto::lockForUpdate()->find($id);
                foreach ($grupo as $cambio) {
                    $campo = $cambio['campo'];
                    $unidad = str_ends_with($campo, '_secundario') ? $producto?->id_unidad_secundaria : $producto?->id_unidad;
                    if (!$producto || $producto->codigo !== $cambio['codigo']
                        || $this->precioEnCentavos($producto->{$campo}) !== $this->precioEnCentavos($cambio['anterior'])
                        || (string) $unidad !== (string) $cambio['unidad']) {
                        throw ValidationException::withMessages(['precios' => "El producto {$cambio['codigo']} cambió desde la vista previa. Vuelve a revisar los precios."]);
                    }
                    $producto->{$campo} = $cambio['nuevo'];
                    $this->registrar($producto, $usuario, $metodo, $campo, $cambio['anterior'], $cambio['nuevo'], $motivo);
                }
                $producto->save();
            }

            return count($cambios);
        }, 3);
    }

    private function precioEnCentavos(?float $precio): ?int
    {
        // La sesión JSON puede devolver un precio entero sin decimales.
        return $precio === null ? null : (int) round($precio * 100);
    }

    public function registrar(
        Producto $producto,
        User $usuario,
        string $metodo,
        string $campo,
        ?float $anterior,
        ?float $nuevo,
        ?string $motivo,
        ?int $ventaId = null,
    ): void {
        if ($anterior === $nuevo) {
            return;
        }

        CambioPrecio::create([
            'producto_id' => $producto->id,
            'producto_codigo' => $producto->codigo,
            'producto_nombre' => $producto->nombre,
            'usuario_id' => $usuario->id,
            'usuario_nombre' => $usuario->name,
            'venta_id' => $ventaId,
            'metodo' => $metodo,
            'campo' => $campo,
            'precio_anterior' => $anterior,
            'precio_nuevo' => $nuevo,
            'motivo' => trim($motivo ?? ''),
            'created_at' => now(),
        ]);
    }
}
