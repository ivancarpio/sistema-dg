<?php

namespace App\Http\Controllers;

use App\Exports\FlujoComprasExport;
use App\Models\Configuracion;
use App\Models\Movimiento;
use App\Models\Proveedor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class ComprasController extends Controller
{
    public function index(Request $request)
    {
        $query = Proveedor::query()->withCount(['movimientos' => function ($q) {
            $q->whereIn(DB::raw('LOWER(tipo)'), ['entrada', 'agregar']);
        }]);

        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre', 'LIKE', "%{$buscar}%")
                    ->orWhere('contacto', 'LIKE', "%{$buscar}%")
                    ->orWhere('telefono', 'LIKE', "%{$buscar}%")
                    ->orWhere('email', 'LIKE', "%{$buscar}%")
                    ->orWhere('identificador_fiscal', 'LIKE', "%{$buscar}%");
            });
        }

        if ($request->input('estado') === 'inactivos') {
            $query->where('activo', false);
        } elseif ($request->input('estado') !== 'todos') {
            $query->where('activo', true);
        }

        $proveedores = $query->orderBy('nombre')->paginate(20)->withQueryString();
        $totales = [
            'proveedores' => Proveedor::where('activo', true)->count(),
            'con_telefono' => Proveedor::where('activo', true)->whereNotNull('telefono')->where('telefono', '!=', '')->count(),
            'inactivos' => Proveedor::where('activo', false)->count(),
        ];

        return view('compras.index', [
            'proveedores' => $proveedores,
            'totales' => $totales,
            'buscar' => $request->input('buscar', ''),
            'estado' => $request->input('estado', 'activos'),
            'monedaSimbolo' => Configuracion::monedaSimbolo(),
        ]);
    }

    public function flujo(Request $request)
    {
        [$movimientos, $totales, $filtros, $proveedoresLista] = $this->datosFlujo($request);

        return view('compras.flujo', [
            'movimientos' => $movimientos,
            'totales' => $totales,
            'filtros' => $filtros,
            'proveedoresLista' => $proveedoresLista,
            'periodo' => $request->input('periodo', 'mes'),
            'proveedorSeleccionado' => $request->input('proveedor', ''),
            'buscar' => $request->input('buscar', ''),
            'monedaSimbolo' => Configuracion::monedaSimbolo(),
        ]);
    }

    public function exportarFlujoExcel(Request $request)
    {
        [$movimientos, $totales, $filtros] = $this->datosFlujo($request);
        $nombreArchivo = 'Flujo_Compras_Inversion_' . now()->format('Ymd_His') . '.xlsx';
        return Excel::download(new FlujoComprasExport($movimientos, $totales, [
            'descripcion' => $filtros ? implode(' | ', $filtros) : 'Flujo de Compras Completo',
        ]), $nombreArchivo);
    }

    private function datosFlujo(Request $request): array
    {
        $query = Movimiento::with(['producto.marca', 'producto.unidad', 'producto.categoria', 'usuario', 'cotizacion', 'proveedorRecord'])
            ->whereIn(DB::raw('LOWER(tipo)'), ['entrada', 'agregar'])
            ->where(function ($q) {
                $q->whereNull('motivo')->orWhere(function ($sub) {
                    $sub->where('motivo', 'NOT LIKE', '%devolución%')->where('motivo', 'NOT LIKE', '%devolucion%')
                        ->where('motivo', 'NOT LIKE', '%anulación%')->where('motivo', 'NOT LIKE', '%anulacion%');
                });
            });

        $periodo = $request->input('periodo', 'mes');
        $filtros = [];
        if ($request->filled('fecha_desde') && $request->filled('fecha_hasta')) {
            $desde = Carbon::parse($request->fecha_desde)->startOfDay();
            $hasta = Carbon::parse($request->fecha_hasta)->endOfDay();
            $query->whereBetween('fecha', [$desde, $hasta]);
            $filtros[] = 'Desde ' . $desde->format('d/m/Y') . ' hasta ' . $hasta->format('d/m/Y');
        } elseif ($periodo === 'hoy') {
            $query->whereDate('fecha', Carbon::today());
            $filtros[] = 'Hoy (' . Carbon::today()->format('d/m/Y') . ')';
        } elseif ($periodo === 'semana') {
            $query->whereBetween('fecha', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            $filtros[] = 'Esta semana';
        } elseif ($periodo === 'mes_anterior') {
            $query->whereBetween('fecha', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()]);
            $filtros[] = 'Mes anterior (' . Carbon::now()->subMonth()->translatedFormat('F Y') . ')';
        } elseif ($periodo === 'anio') {
            $query->whereYear('fecha', Carbon::now()->year);
            $filtros[] = 'Año ' . Carbon::now()->year;
        } elseif ($periodo === 'todos') {
            $filtros[] = 'Historial completo';
        } else {
            $query->whereBetween('fecha', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
            $filtros[] = 'Este mes (' . Carbon::now()->translatedFormat('F Y') . ')';
        }

        if ($request->filled('proveedor')) {
            $nombre = trim($request->proveedor);
            $query->where(function ($q) use ($nombre) {
                $q->where('proveedor', 'LIKE', "%{$nombre}%")
                    ->orWhereHas('proveedorRecord', fn ($rel) => $rel->where('nombre', 'LIKE', "%{$nombre}%"));
            });
            $filtros[] = 'Proveedor: ' . $nombre;
        }

        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $palabras = array_filter(explode(' ', $buscar));
            $query->where(function ($q) use ($palabras) {
                foreach ($palabras as $palabra) {
                    $q->where(function ($sub) use ($palabra) {
                        $sub->where('motivo', 'LIKE', "%{$palabra}%")
                            ->orWhere('proveedor', 'LIKE', "%{$palabra}%")
                            ->orWhereHas('producto', function ($producto) use ($palabra) {
                                $producto->where('nombre', 'LIKE', "%{$palabra}%")
                                    ->orWhere('codigo', 'LIKE', "%{$palabra}%")
                                    ->orWhereHas('marca', fn ($marca) => $marca->where('nombre', 'LIKE', "%{$palabra}%"));
                            });
                    });
                }
            });
            $filtros[] = "Búsqueda: '{$buscar}'";
        }

        $movimientos = $query->orderByDesc('fecha')->orderByDesc('id')->get();
        $totalInversion = 0;
        $totalUnidades = 0;
        $mapa = [];

        foreach ($movimientos as $movimiento) {
            $cantidad = (float) ($movimiento->cantidad ?? 0);
            $costoUnitario = (float) ($movimiento->costo_unitario > 0 ? $movimiento->costo_unitario : ($movimiento->producto->costo ?? 0));
            $costoTotal = (float) ($movimiento->costo_total > 0 ? $movimiento->costo_total : ($cantidad * $costoUnitario));
            $movimiento->costo_unitario_calculado = $costoUnitario;
            $movimiento->costo_total_calculado = $costoTotal;
            $cotizacion = $movimiento->cotizacion;
            $movimiento->proveedor_nombre = $movimiento->proveedorRecord?->nombre
                ?: ($movimiento->proveedor ?: ($cotizacion?->destinatario_empresa ?: ($cotizacion?->destinatario_nombre ?: 'Reposición General')));
            $movimiento->proveedor = $movimiento->proveedor_nombre;

            $totalInversion += $costoTotal;
            $totalUnidades += $cantidad;
            $nombre = $movimiento->proveedor_nombre;
            if (!isset($mapa[$nombre])) $mapa[$nombre] = ['proveedor' => $nombre, 'inversion' => 0, 'unidades' => 0, 'compras' => 0];
            $mapa[$nombre]['inversion'] += $costoTotal;
            $mapa[$nombre]['unidades'] += $cantidad;
            $mapa[$nombre]['compras']++;
        }

        $top = array_values($mapa);
        usort($top, fn ($a, $b) => $b['inversion'] <=> $a['inversion']);
        $proveedoresLista = Proveedor::where('activo', true)->orderBy('nombre')->pluck('nombre')->all();
        $listaLegacy = Movimiento::whereNotNull('proveedor')->where('proveedor', '!=', '')->distinct()->pluck('proveedor')->all();
        $proveedoresLista = array_values(array_unique(array_merge($proveedoresLista, $listaLegacy)));
        natcasesort($proveedoresLista);

        return [$movimientos, [
            'total_inversion' => round($totalInversion, 2),
            'total_unidades' => $totalUnidades,
            'total_movimientos' => $movimientos->count(),
            'proveedor_principal' => $top[0]['proveedor'] ?? 'N/A',
            'top_proveedores' => array_slice($top, 0, 5),
        ], $filtros, $proveedoresLista];
    }
}
