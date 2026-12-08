<?php

namespace App\Http\Controllers;

use App\Models\Movimiento;
use App\Models\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProveedorController extends Controller
{
    public function store(Request $request)
    {
        $datos = $this->validar($request);
        if ($this->nombreExiste($datos['nombre'])) {
            return back()->withInput()->withErrors(['nombre' => 'Ya existe un proveedor con ese nombre.']);
        }

        Proveedor::create($datos + ['activo' => true]);
        return redirect()->route('compras.index')->with('success', 'Proveedor registrado correctamente.');
    }

    public function storeRapido(Request $request)
    {
        $datos = $this->validar($request, true);
        $existente = Proveedor::whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower($datos['nombre'])])->first();
        if ($existente) {
            return response()->json(['success' => false, 'message' => 'Ya existe un proveedor con ese nombre.'], 422);
        }

        $proveedor = Proveedor::create($datos + ['activo' => true]);
        return response()->json([
            'success' => true,
            'message' => 'Proveedor agregado al directorio.',
            'proveedor' => ['id' => $proveedor->id, 'nombre' => $proveedor->nombre],
        ]);
    }

    public function update(Request $request, $id)
    {
        $proveedor = Proveedor::findOrFail($id);
        $datos = $this->validar($request);
        if ($this->nombreExiste($datos['nombre'], $proveedor->id)) {
            return back()->withInput()->withErrors(['nombre' => 'Ya existe otro proveedor con ese nombre.']);
        }

        $proveedor->update($datos);
        DB::table('movimientos')->where('id_proveedor', $proveedor->id)->update(['proveedor' => $proveedor->nombre]);

        if ($request->input('origen') === 'listado') {
            return redirect()->route('compras.index')->with('success', 'Proveedor actualizado correctamente.');
        }

        return redirect()->route('compras.proveedores.show', $proveedor->id)->with('success', 'Ficha del proveedor actualizada.');
    }

    public function toggleEstado($id)
    {
        $proveedor = Proveedor::findOrFail($id);
        $proveedor->activo = !$proveedor->activo;
        $proveedor->save();
        return back()->with('success', $proveedor->activo ? 'Proveedor activado.' : 'Proveedor archivado.');
    }

    public function show(Request $request, $id)
    {
        $proveedor = Proveedor::findOrFail($id);
        $consultaMovimientos = Movimiento::with(['producto.marca', 'producto.unidad', 'usuario'])
            ->whereIn(DB::raw('LOWER(tipo)'), ['entrada', 'agregar'])
            ->where(function ($q) use ($proveedor) {
                $q->where('id_proveedor', $proveedor->id)->orWhere(function ($legacy) use ($proveedor) {
                    $legacy->whereNull('id_proveedor')->whereRaw('LOWER(TRIM(proveedor)) = ?', [mb_strtolower(trim($proveedor->nombre))]);
                });
            })
            ->where(function ($q) {
                $q->whereNull('motivo')->orWhere(function ($sub) {
                    $sub->where('motivo', 'NOT LIKE', '%devolución%')->where('motivo', 'NOT LIKE', '%devolucion%')
                        ->where('motivo', 'NOT LIKE', '%anulación%')->where('motivo', 'NOT LIKE', '%anulacion%');
                });
            });

        $todosMovimientos = (clone $consultaMovimientos)->get();
        $movimientos = (clone $consultaMovimientos)->orderByDesc('fecha')->orderByDesc('id')->paginate(20)->withQueryString();
        $kpis = [
            'compras' => $todosMovimientos->count(),
            'inversion' => $todosMovimientos->sum(function ($movimiento) {
                $unitario = (float) ($movimiento->costo_unitario > 0 ? $movimiento->costo_unitario : ($movimiento->producto->costo ?? 0));
                return (float) ($movimiento->costo_total > 0 ? $movimiento->costo_total : ($unitario * (float) $movimiento->cantidad));
            }),
            'unidades' => $todosMovimientos->sum('cantidad'),
        ];

        return view('compras.proveedor', compact('proveedor', 'movimientos', 'kpis'));
    }

    private function validar(Request $request, bool $rapido = false): array
    {
        $datos = $request->validate([
            'nombre' => 'required|string|max:255',
            'contacto' => 'nullable|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:100',
            'direccion' => 'nullable|string|max:255',
            'identificador_fiscal' => 'nullable|string|max:50',
            'notas' => $rapido ? 'nullable|string|max:2000' : 'nullable|string',
        ]);

        foreach ($datos as $campo => $valor) {
            $datos[$campo] = is_string($valor) ? trim($valor) : $valor;
            if ($datos[$campo] === '') $datos[$campo] = null;
        }
        $datos['nombre'] = trim($datos['nombre']);
        return $datos;
    }

    private function nombreExiste(string $nombre, ?int $excepto = null): bool
    {
        return Proveedor::query()
            ->when($excepto, fn ($q) => $q->where('id', '!=', $excepto))
            ->whereRaw('LOWER(TRIM(nombre)) = ?', [mb_strtolower(trim($nombre))])
            ->exists();
    }
}
