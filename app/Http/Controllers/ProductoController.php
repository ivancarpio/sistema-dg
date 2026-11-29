<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\Marca;
use App\Models\Unidad;
use App\Models\Categoria;
use App\Services\CodigoProductoService;
use App\Exports\ProductosExport;
use App\Exports\FlujoComprasExport;
use App\Exports\RentabilidadExport;
use App\Models\Movimiento;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ProductoController extends Controller
{
    // 1. Mostrar la pantalla
    public function index()
    {
        ini_set('memory_limit', '512M');
        $productos = Producto::with([
            'marca:id,nombre', 
            'unidad:id,nombre', 
            'unidadSecundaria:id,nombre', 
            'categoria:id,nombre'
        ])->orderBy('nombre', 'asc')->get();

        $marcas = Marca::all();
        $unidades = Unidad::all();
        $categorias = Categoria::orderBy('nombre')->get();

        // Estadísticas clave calculadas directamente en MySQL (ultrarrápido, ~2ms y 0 saturación de RAM)
        $stats = Producto::selectRaw("
            COUNT(*) as total_productos,
            COALESCE(SUM(stock), 0) as total_stock,
            COALESCE(SUM(CASE WHEN COALESCE(stock, 0) <= CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END THEN 1 ELSE 0 END), 0) as criticos,
            COALESCE(SUM(CASE WHEN COALESCE(stock, 0) > CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END 
                               AND COALESCE(stock, 0) <= GREATEST(CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END * 2, CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END + 5) THEN 1 ELSE 0 END), 0) as alerta,
            COALESCE(SUM(CASE WHEN COALESCE(stock, 0) <= 0 THEN 1 ELSE 0 END), 0) as agotados,
            COALESCE(SUM(COALESCE(stock, 0) * COALESCE(precio_venta, 0)), 0) as valor_inventario
        ")->first();

        $totalProductos = $stats->total_productos ?? 0;
        $totalStockUnidades = $stats->total_stock ?? 0;
        $productosCriticos = $stats->criticos ?? 0;
        $productosAlerta = $stats->alerta ?? 0;
        $productosAgotados = $stats->agotados ?? 0;
        $productosStockBajo = $productosCriticos;
        $valorInventario = $stats->valor_inventario ?? 0;
        $tipoCambio = app(\App\Services\TipoCambioService::class)->actual();

        return view('productos.index', compact(
            'productos', 'marcas', 'unidades', 'categorias',
            'totalProductos', 'totalStockUnidades', 'productosCriticos', 'productosAlerta',
            'productosAgotados', 'productosStockBajo', 'valorInventario', 'tipoCambio'
        ));
    }

    
    // 2. Guardar el nuevo producto
    public function store(Request $request)
    {
        // Si no se proporcionó código, auto-generar con el estándar
        if (empty($request->codigo)) {
            $request->merge(['codigo' => CodigoProductoService::generarCodigo($request->nombre ?? '')]);
        }

        // Validamos que el código no se repita en la base de datos
        $request->validate([
            'codigo'                    => 'required|unique:productos,codigo',
            'nombre'                    => 'required|string|max:255',
            'precio_venta'              => 'required|numeric|min:0',
            'precio_cliente'            => 'nullable|numeric|min:0',
            'costo'                     => 'nullable|numeric|min:0',
            'id_unidad'                 => 'required|exists:unidades,id',
            'stock_inicial'             => 'nullable|integer|min:0',
            'stock_minimo'              => 'nullable|integer|min:0',
            'id_unidad_secundaria'      => 'nullable|exists:unidades,id',
            'factor_conversion'         => 'nullable|numeric|min:0.01',
            'precio_venta_secundario'   => 'nullable|numeric|min:0',
            'precio_cliente_secundario' => 'nullable|numeric|min:0',
        ]);

        if ($request->filled('id_unidad_secundaria')) {
            $pvsCheck = floatval($request->input('precio_venta_secundario', 0));
            $pcsCheck = floatval($request->input('precio_cliente_secundario', 0));
            if ($pvsCheck <= 0 && $pcsCheck <= 0) {
                return back()->withInput()->with('error', 'Si habilitas unidad secundaria/empaque, debes ingresar un precio de venta secundario mayor a 0.');
            }
        }

        DB::transaction(function () use ($request) {
            $producto = new Producto();
            $producto->codigo = $request->codigo;
            $producto->nombre = $request->nombre;
            $producto->descripcion = $request->descripcion;
            $producto->id_marca = $request->id_marca;
            $producto->id_categoria = $request->id_categoria;
            $producto->id_unidad = $request->id_unidad;
            $producto->costo = floatval($request->costo ?? 0);
            $producto->precio_venta = floatval($request->precio_venta);
            $producto->precio_cliente = ($request->filled('precio_cliente') && is_numeric($request->precio_cliente)) ? floatval($request->precio_cliente) : null;

            // Unidad secundaria / empaque
            if ($request->filled('id_unidad_secundaria')) {
                $producto->id_unidad_secundaria = intval($request->id_unidad_secundaria);
                $producto->factor_conversion = ($request->filled('factor_conversion') && is_numeric($request->factor_conversion) && floatval($request->factor_conversion) > 0)
                    ? floatval($request->factor_conversion)
                    : 1.00;

                $pvs = ($request->filled('precio_venta_secundario') && is_numeric($request->precio_venta_secundario)) ? floatval($request->precio_venta_secundario) : null;
                $pcs = ($request->filled('precio_cliente_secundario') && is_numeric($request->precio_cliente_secundario)) ? floatval($request->precio_cliente_secundario) : null;

                if (($pvs === null || $pvs <= 0) && ($pcs !== null && $pcs > 0)) {
                    $pvs = $pcs;
                } elseif (($pcs === null || $pcs <= 0) && ($pvs !== null && $pvs > 0)) {
                    $pcs = $pvs;
                }

                $producto->precio_venta_secundario = $pvs;
                $producto->precio_cliente_secundario = $pcs;
            } else {
                $producto->id_unidad_secundaria = null;
                $producto->factor_conversion = 1.00;
                $producto->precio_venta_secundario = null;
                $producto->precio_cliente_secundario = null;
            }

            $stockIni = max(0, intval($request->stock_inicial ?? 0));
            $producto->stock = $stockIni;
            $producto->stock_minimo = max(0, intval($request->stock_minimo ?? 0));

            $producto->timestamps = false;
            $producto->save();

            if ($stockIni > 0) {
                $costoUnit = floatval($producto->costo ?? 0);
                Movimiento::create([
                    'id_producto'    => $producto->id,
                    'id_usuario'     => auth()->id() ?? 1,
                    'tipo'           => 'Entrada',
                    'cantidad'       => $stockIni,
                    'costo_unitario' => $costoUnit,
                    'costo_total'    => round($stockIni * $costoUnit, 2),
                    'stock_anterior' => 0,
                    'stock_nuevo'    => $stockIni,
                    'motivo'         => 'Stock inicial al registrar producto',
                    'fecha'          => now(),
                ]);
            }
        });

        return back()->with('success', '¡Producto registrado en el catálogo con éxito!');
    }

    // 3. Actualizar el producto (El Lápiz)
    public function update(Request $request, $id)
    {   
        // Si el código viene vacío, auto-generar
        if (empty($request->codigo)) {
            $request->merge(['codigo' => CodigoProductoService::generarCodigo($request->nombre ?? '', (int)$id)]);
        }

        // Validamos asegurándonos de ignorar el código del producto actual para que no dé falso error de "código repetido"
        $request->validate([
            'codigo'                    => 'required|unique:productos,codigo,' . $id,
            'nombre'                    => 'required|string|max:255',
            'precio_venta'              => 'required|numeric|min:0',
            'precio_cliente'            => 'nullable|numeric|min:0',
            'costo'                     => 'nullable|numeric|min:0',
            'id_unidad'                 => 'required|exists:unidades,id',
            'stock_minimo'              => 'nullable|integer|min:0',
            'id_unidad_secundaria'      => 'nullable|exists:unidades,id',
            'factor_conversion'         => 'nullable|numeric|min:0.01',
            'precio_venta_secundario'   => 'nullable|numeric|min:0',
            'precio_cliente_secundario' => 'nullable|numeric|min:0',
        ]);

        if ($request->filled('id_unidad_secundaria')) {
            $pvsCheck = floatval($request->input('precio_venta_secundario', 0));
            $pcsCheck = floatval($request->input('precio_cliente_secundario', 0));
            if ($pvsCheck <= 0 && $pcsCheck <= 0) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Si habilitas unidad secundaria/empaque, debes ingresar un precio de venta secundario mayor a 0.'
                    ], 422);
                }
                return back()->withInput()->with('error', 'Si habilitas unidad secundaria/empaque, debes ingresar un precio de venta secundario mayor a 0.');
            }
        }

        $producto = Producto::findOrFail($id);
        
        $producto->codigo = $request->codigo;
        $producto->nombre = $request->nombre;
        $producto->descripcion = $request->descripcion;
        $producto->id_marca = $request->id_marca;
        $producto->id_categoria = $request->id_categoria;
        $producto->id_unidad = $request->id_unidad;
        $producto->costo = $request->costo ?? 0;
        $producto->precio_venta = $request->precio_venta;
        $producto->precio_cliente = ($request->filled('precio_cliente') && is_numeric($request->precio_cliente)) ? floatval($request->precio_cliente) : null;
        
        // Unidad secundaria / empaque
        if ($request->filled('id_unidad_secundaria')) {
            $producto->id_unidad_secundaria = intval($request->id_unidad_secundaria);
            $producto->factor_conversion = ($request->filled('factor_conversion') && is_numeric($request->factor_conversion) && floatval($request->factor_conversion) > 0)
                ? floatval($request->factor_conversion)
                : 1.00;

            $pvs = ($request->filled('precio_venta_secundario') && is_numeric($request->precio_venta_secundario)) ? floatval($request->precio_venta_secundario) : null;
            $pcs = ($request->filled('precio_cliente_secundario') && is_numeric($request->precio_cliente_secundario)) ? floatval($request->precio_cliente_secundario) : null;

            if (($pvs === null || $pvs <= 0) && ($pcs !== null && $pcs > 0)) {
                $pvs = $pcs;
            } elseif (($pcs === null || $pcs <= 0) && ($pvs !== null && $pvs > 0)) {
                $pcs = $pvs;
            }

            $producto->precio_venta_secundario = $pvs;
            $producto->precio_cliente_secundario = $pcs;
        } else {
            $producto->id_unidad_secundaria = null;
            $producto->factor_conversion = 1.00;
            $producto->precio_venta_secundario = null;
            $producto->precio_cliente_secundario = null;
        }
        
        $producto->stock_minimo = $request->stock_minimo ?? 0;

        $producto->save();

        if ($request->ajax() || $request->wantsJson()) {
            $producto->load(['categoria:id,nombre', 'marca:id,nombre', 'unidad:id,nombre', 'unidadSecundaria:id,nombre']);
            return response()->json([
                'success' => true,
                'message' => '¡Producto "' . $producto->nombre . '" actualizado correctamente!',
                'producto' => [
                    'id'                        => $producto->id,
                    'nombre'                    => $producto->nombre,
                    'codigo'                    => $producto->codigo,
                    'descripcion'               => $producto->descripcion ?? '',
                    'precio_venta'              => floatval($producto->precio_venta ?? 0),
                    'precio_cliente'            => $producto->precio_cliente !== null ? floatval($producto->precio_cliente) : null,
                    'costo'                     => floatval($producto->costo ?? 0),
                    'stock'                     => intval($producto->stock ?? 0),
                    'stock_minimo'              => intval($producto->stock_minimo ?? 0),
                    'id_categoria'              => $producto->id_categoria,
                    'categoria_nombre'          => optional($producto->categoria)->nombre,
                    'id_marca'                  => $producto->id_marca,
                    'marca_nombre'              => optional($producto->marca)->nombre,
                    'id_unidad'                 => $producto->id_unidad,
                    'unidad_nombre'             => optional($producto->unidad)->nombre,
                    'id_unidad_secundaria'      => $producto->id_unidad_secundaria,
                    'unidad_secundaria_nombre'  => optional($producto->unidadSecundaria)->nombre,
                    'factor_conversion'         => $producto->factor_conversion ? floatval($producto->factor_conversion) : 1,
                    'precio_venta_secundario'   => $producto->precio_venta_secundario !== null ? floatval($producto->precio_venta_secundario) : null,
                    'precio_cliente_secundario' => $producto->precio_cliente_secundario !== null ? floatval($producto->precio_cliente_secundario) : null,
                ]
            ]);
        }

        return back()->with('success', '¡Producto actualizado correctamente!');
    }

    // 4. Eliminar el producto (El Basurero)
    public function destroy(Request $request, $id)
    {
        try {
            DB::transaction(function () use ($id) {
                $producto = Producto::lockForUpdate()->findOrFail($id);

                if (intval($producto->stock ?? 0) > 0) {
                    throw new \RuntimeException('No puedes eliminar este producto mientras tenga stock disponible (' . intval($producto->stock) . ' unidades). Realiza un ajuste de salida a 0 primero.');
                }

                $tieneVentas = DB::table('detalle_ventas')->where('id_producto', $id)->exists();
                if ($tieneVentas) {
                    throw new \RuntimeException('No puedes eliminar este producto porque ya tiene ventas registradas en el historial.');
                }

                $tieneMovimientos = DB::table('movimientos')->where('id_producto', $id)->exists();
                if ($tieneMovimientos) {
                    throw new \RuntimeException('No puedes eliminar este producto porque posee movimientos de Kardex/Compras en auditoría.');
                }

                DB::table('cierre_mes_checks')->where('id_producto', $id)->delete();
                $producto->delete();
            });

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => '¡Producto eliminado del catálogo con éxito!',
                    'id'      => (int)$id
                ]);
            }

            return back()->with('success', '¡Producto eliminado del catálogo con éxito!');
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 422);
            }
            return back()->with('error', $e->getMessage());
        }
    }

    // 5. Endpoint AJAX para auto-generar código estándar ferretero
    public function generarCodigoAjax(Request $request)
    {
        $nombre = $request->query('nombre', '');
        $id = $request->query('id') ? (int)$request->query('id') : null;
        $codigo = CodigoProductoService::generarCodigo($nombre, $id);
        return response()->json(['codigo' => $codigo]);
    }

    public function storeCategoria(Request $request)
    {
        $request->validate([
            'nombre'      => 'required|string|max:120|unique:categorias,nombre',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'nombre.required' => 'El nombre de la categoría es obligatorio.',
            'nombre.unique'   => 'Ya existe una categoría con ese nombre.',
        ]);

        $categoria = new Categoria();
        $categoria->nombre = trim($request->nombre);
        $categoria->descripcion = trim((string)$request->descripcion) ?: null;
        $categoria->save();

        return back()->with('success', 'Categoría creada exitosamente.');
    }

    // 6. Exportar Catálogo de Productos a Excel
    public function exportarExcel(Request $request)
    {
        ini_set('memory_limit', '512M');
        $query = Producto::with(['marca', 'unidad', 'unidadSecundaria', 'categoria']);

        $filtrosDesc = [];
        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $palabras = array_filter(explode(' ', $buscar));
            $query->where(function($q) use ($palabras) {
                foreach ($palabras as $p) {
                    $q->where(function($sub) use ($p) {
                        $sub->where('nombre', 'LIKE', "%{$p}%")
                            ->orWhere('codigo', 'LIKE', "%{$p}%")
                            ->orWhereHas('marca', function($qm) use ($p) {
                                $qm->where('nombre', 'LIKE', "%{$p}%");
                            });
                    });
                }
            });
            $filtrosDesc[] = "Búsqueda: '{$buscar}'";
        }

        if ($request->filled('categoria')) {
            $query->where('id_categoria', $request->categoria);
            $cat = Categoria::find($request->categoria);
            if ($cat) $filtrosDesc[] = "Categoría: {$cat->nombre}";
        }

        if ($request->filled('marca')) {
            $query->where('id_marca', $request->marca);
            $m = Marca::find($request->marca);
            if ($m) $filtrosDesc[] = "Marca: {$m->nombre}";
        }

        if ($request->filled('estado_stock')) {
            $estado = $request->estado_stock;
            if ($estado === 'con_stock') {
                $query->where('stock', '>', 0);
                $filtrosDesc[] = "Solo con Stock (>0)";
            } elseif ($estado === 'agotado') {
                $query->where('stock', '<=', 0);
                $filtrosDesc[] = "Solo Agotados (0)";
            } elseif ($estado === 'critico') {
                $query->whereRaw('stock <= IF(stock_minimo > 0, stock_minimo, 5)');
                $filtrosDesc[] = "Solo Críticos (≤ Mínimo)";
            } elseif ($estado === 'alerta') {
                $query->whereRaw('COALESCE(stock, 0) > CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END AND COALESCE(stock, 0) <= GREATEST(CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END * 2, CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END + 5)');
                $filtrosDesc[] = "Por Agotarse";
            } elseif ($estado === 'optimo') {
                $query->whereRaw('COALESCE(stock, 0) > GREATEST(CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END * 2, CASE WHEN COALESCE(stock_minimo, 0) > 0 THEN stock_minimo ELSE 5 END + 5)');
                $filtrosDesc[] = "Stock Óptimo";
            }
        }

        $productos = $query->orderBy('nombre', 'asc')->get();

        $totales = [
            'total_productos' => $productos->count(),
            'total_stock'     => $productos->sum('stock'),
            'total_valor'     => $productos->sum(function($p) { return ($p->stock ?? 0) * ($p->precio_venta ?? 0); }),
            'total_costo'     => $productos->sum(function($p) { return ($p->stock ?? 0) * ($p->costo ?? 0); }),
        ];

        $filtros = [
            'descripcion' => !empty($filtrosDesc) ? implode(' | ', $filtrosDesc) : 'Catálogo Maestro Completo'
        ];

        $nombreArchivo = 'Catalogo_Productos_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new ProductosExport($productos, $totales, $filtros), $nombreArchivo);
    }

    // 7. Flujo de Compras & Inversión en Reposición de Inventario
    protected function getFlujoComprasData(Request $request)
    {
        $query = Movimiento::with(['producto.marca', 'producto.unidad', 'producto.categoria', 'usuario', 'cotizacion'])
            ->whereIn(DB::raw('LOWER(tipo)'), ['entrada', 'agregar'])
            ->where(function ($q) {
                $q->whereNull('motivo')
                  ->orWhere(function ($q2) {
                      $q2->where('motivo', 'NOT LIKE', '%devolución%')
                         ->where('motivo', 'NOT LIKE', '%devolucion%')
                         ->where('motivo', 'NOT LIKE', '%anulación%')
                         ->where('motivo', 'NOT LIKE', '%anulacion%');
                  });
            });

        $periodo = $request->input('periodo', 'mes');
        $filtrosDesc = [];

        // Rango de fechas
        if ($request->filled('fecha_desde') && $request->filled('fecha_hasta')) {
            $desde = Carbon::parse($request->fecha_desde)->startOfDay();
            $hasta = Carbon::parse($request->fecha_hasta)->endOfDay();
            $query->whereBetween('fecha', [$desde, $hasta]);
            $filtrosDesc[] = "Desde " . $desde->format('d/m/Y') . " hasta " . $hasta->format('d/m/Y');
        } elseif ($periodo === 'hoy') {
            $query->whereDate('fecha', Carbon::today());
            $filtrosDesc[] = "Hoy (" . Carbon::today()->format('d/m/Y') . ")";
        } elseif ($periodo === 'semana') {
            $query->whereBetween('fecha', [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
            $filtrosDesc[] = "Esta semana";
        } elseif ($periodo === 'mes_anterior') {
            $query->whereBetween('fecha', [Carbon::now()->subMonth()->startOfMonth(), Carbon::now()->subMonth()->endOfMonth()]);
            $filtrosDesc[] = "Mes anterior (" . Carbon::now()->subMonth()->translatedFormat('F Y') . ")";
        } elseif ($periodo === 'anio') {
            $query->whereYear('fecha', Carbon::now()->year);
            $filtrosDesc[] = "Año " . Carbon::now()->year;
        } elseif ($periodo === 'todos') {
            $filtrosDesc[] = "Historial completo";
        } else {
            // Por defecto: este mes
            $query->whereBetween('fecha', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()]);
            $filtrosDesc[] = "Este mes (" . Carbon::now()->translatedFormat('F Y') . ")";
        }

        // Filtro por proveedor
        if ($request->filled('proveedor')) {
            $prov = trim($request->proveedor);
            $query->where('proveedor', 'LIKE', "%{$prov}%");
            $filtrosDesc[] = "Proveedor: {$prov}";
        }

        // Filtro por búsqueda de producto / marca
        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $palabras = array_filter(explode(' ', $buscar));
            $query->where(function($q) use ($palabras) {
                foreach ($palabras as $p) {
                    $q->where(function($sub) use ($p) {
                        $sub->where('motivo', 'LIKE', "%{$p}%")
                            ->orWhere('proveedor', 'LIKE', "%{$p}%")
                            ->orWhereHas('producto', function($qp) use ($p) {
                                $qp->where('nombre', 'LIKE', "%{$p}%")
                                   ->orWhere('codigo', 'LIKE', "%{$p}%")
                                   ->orWhereHas('marca', function($qm) use ($p) {
                                       $qm->where('nombre', 'LIKE', "%{$p}%");
                                   });
                            });
                    });
                }
            });
            $filtrosDesc[] = "Búsqueda: '{$buscar}'";
        }

        $movimientos = $query->orderBy('fecha', 'desc')->orderBy('id', 'desc')->get();

        // Calcular totales e inversión
        $totalInversion = 0;
        $totalUnidades = 0;
        $proveedoresMap = [];

        foreach ($movimientos as $m) {
            $cant = floatval($m->cantidad ?? 0);
            $cUnit = floatval($m->costo_unitario > 0 ? $m->costo_unitario : (optional($m->producto)->costo ?? 0));
            $cTotal = floatval($m->costo_total > 0 ? $m->costo_total : ($cant * $cUnit));

            // Si el registro previo no tenía costo_total guardado, lo normalizamos
            $m->costo_unitario_calculado = $cUnit;
            $m->costo_total_calculado = $cTotal;

            $totalInversion += $cTotal;
            $totalUnidades += $cant;

            $provNom = $m->proveedor ?: (optional($m->cotizacion)->destinatario_empresa ?: (optional($m->cotizacion)->destinatario_nombre ?: 'Reposición General'));
            if (!isset($proveedoresMap[$provNom])) {
                $proveedoresMap[$provNom] = ['proveedor' => $provNom, 'inversion' => 0, 'unidades' => 0, 'compras' => 0];
            }
            $proveedoresMap[$provNom]['inversion'] += $cTotal;
            $proveedoresMap[$provNom]['unidades'] += $cant;
            $proveedoresMap[$provNom]['compras'] += 1;
        }

        usort($proveedoresMap, function($a, $b) {
            return $b['inversion'] <=> $a['inversion'];
        });

        $proveedorPrincipal = !empty($proveedoresMap) ? $proveedoresMap[0]['proveedor'] : 'N/A';

        $totales = [
            'total_inversion'     => round($totalInversion, 2),
            'total_unidades'      => $totalUnidades,
            'total_movimientos'   => $movimientos->count(),
            'proveedor_principal' => $proveedorPrincipal,
            'top_proveedores'     => array_slice($proveedoresMap, 0, 5),
        ];

        return [$movimientos, $totales, $filtrosDesc];
    }

    public function flujoCompras(Request $request)
    {
        [$movimientos, $totales, $filtrosDesc] = $this->getFlujoComprasData($request);

        $items = $movimientos->map(function($m) {
            $prod = $m->producto;
            return [
                'id'           => $m->id,
                'fecha'        => Carbon::parse($m->fecha)->format('d/m/Y H:i'),
                'codigo'       => optional($prod)->codigo ?? 'N/A',
                'producto'     => optional($prod)->nombre ?? 'Producto no encontrado',
                'marca'        => optional(optional($prod)->marca)->nombre ?? 'Genérico',
                'categoria'    => optional(optional($prod)->categoria)->nombre ?? 'General',
                'cantidad'     => intval($m->cantidad),
                'unidad'       => optional(optional($prod)->unidad)->nombre ?? 'u.',
                'costo_unit'   => number_format($m->costo_unitario_calculado ?? 0, 2),
                'costo_total'  => number_format($m->costo_total_calculado ?? 0, 2),
                'costo_total_raw' => $m->costo_total_calculado ?? 0,
                'proveedor'    => $m->proveedor ?: (optional($m->cotizacion)->destinatario_empresa ?: (optional($m->cotizacion)->destinatario_nombre ?: 'Reposición General')),
                'responsable'  => optional($m->usuario)->name ?? 'Sistema',
                'motivo'       => $m->motivo ?? 'Ingreso de stock',
            ];
        });

        $proveedoresLista = DB::table('movimientos')
            ->whereNotNull('proveedor')
            ->where('proveedor', '!=', '')
            ->distinct()
            ->pluck('proveedor')
            ->toArray();

        return response()->json([
            'success'           => true,
            'totales'           => $totales,
            'filtros'           => !empty($filtrosDesc) ? implode(' | ', $filtrosDesc) : 'Este mes',
            'proveedores_lista' => $proveedoresLista,
            'items'             => $items,
        ]);
    }

    public function exportarFlujoComprasExcel(Request $request)
    {
        ini_set('memory_limit', '512M');
        [$movimientos, $totales, $filtrosDesc] = $this->getFlujoComprasData($request);

        $filtros = [
            'descripcion' => !empty($filtrosDesc) ? implode(' | ', $filtrosDesc) : 'Flujo de Compras Completo'
        ];

        $nombreArchivo = 'Flujo_Compras_Inversion_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new FlujoComprasExport($movimientos, $totales, $filtros), $nombreArchivo);
    }

    /**
     * Calcula los datos completos para el Análisis de Rentabilidad, Rotación y Clientes.
     */
    protected function getRentabilidadData(Request $request): array
    {
        $periodo = $request->input('periodo', 'mes');
        $estadoRotacion = $request->input('estado_rotacion', 'todos');
        $buscar = trim($request->input('buscar', ''));
        $categoriaId = $request->input('categoria', '');
        $orden = $request->input('orden', 'cantidad_desc');

        $filtrosDesc = [];
        $hoy = Carbon::today();

        switch ($periodo) {
            case 'hoy':
                $fechaInicio = Carbon::today()->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                $filtrosDesc[] = 'Hoy (' . $hoy->format('d/m/Y') . ')';
                break;
            case '7_dias':
                $fechaInicio = Carbon::today()->subDays(7)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                $filtrosDesc[] = 'Últimos 7 días';
                break;
            case '30_dias':
                $fechaInicio = Carbon::today()->subDays(30)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                $filtrosDesc[] = 'Últimos 30 días';
                break;
            case '90_dias':
                $fechaInicio = Carbon::today()->subDays(90)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                $filtrosDesc[] = 'Últimos 90 días (Trimestre)';
                break;
            case 'anio':
                $fechaInicio = Carbon::today()->startOfYear();
                $fechaFin = Carbon::today()->endOfYear();
                $filtrosDesc[] = 'Año ' . Carbon::today()->year;
                break;
            case 'todo':
                $fechaInicio = Carbon::parse('2020-01-01')->startOfDay();
                $fechaFin = Carbon::now()->endOfDay();
                $filtrosDesc[] = 'Histórico Completo';
                break;
            case 'mes':
            default:
                $mesInput = $request->input('mes');
                if ($mesInput && preg_match('/^\d{4}-\d{2}$/', $mesInput)) {
                    $fechaMes = Carbon::createFromFormat('Y-m', $mesInput);
                } else {
                    $fechaMes = Carbon::today();
                }
                $fechaInicio = $fechaMes->copy()->startOfMonth();
                $fechaFin = $fechaMes->copy()->endOfMonth();
                $mesesNombres = [1=>'Enero', 2=>'Febrero', 3=>'Marzo', 4=>'Abril', 5=>'Mayo', 6=>'Junio', 7=>'Julio', 8=>'Agosto', 9=>'Septiembre', 10=>'Octubre', 11=>'Noviembre', 12=>'Diciembre'];
                $filtrosDesc[] = 'Mes: ' . $mesesNombres[$fechaMes->month] . ' ' . $fechaMes->year;
                $periodo = 'mes';
                break;
        }

        // 1. Estadísticas agregadas de ventas de productos en el rango de fechas
        $ventasStats = DB::table('detalle_ventas')
            ->join('ventas', 'detalle_ventas.id_venta', '=', 'ventas.id')
            ->where('ventas.estado', '!=', 'Anulada')
            ->whereNull('ventas.comprobante_consolidado_id')
            ->whereBetween('ventas.fecha', [$fechaInicio, $fechaFin])
            ->select(
                'detalle_ventas.id_producto',
                DB::raw('SUM(detalle_ventas.cantidad * COALESCE(detalle_ventas.factor_conversion, 1)) as total_cantidad'),
                DB::raw('SUM(detalle_ventas.subtotal) as total_monto'),
                DB::raw('MAX(ventas.fecha) as ultima_venta'),
                DB::raw('COUNT(DISTINCT ventas.id) as total_operaciones')
            )
            ->groupBy('detalle_ventas.id_producto')
            ->get()
            ->keyBy('id_producto');

        // 2. Principales clientes por producto en el período
        $clientesAgrupados = DB::table('detalle_ventas')
            ->join('ventas', 'detalle_ventas.id_venta', '=', 'ventas.id')
            ->leftJoin('clientes', 'ventas.id_cliente', '=', 'clientes.id')
            ->where('ventas.estado', '!=', 'Anulada')
            ->whereNull('ventas.comprobante_consolidado_id')
            ->whereBetween('ventas.fecha', [$fechaInicio, $fechaFin])
            ->select(
                'detalle_ventas.id_producto',
                DB::raw("COALESCE(NULLIF(clientes.nombre, ''), NULLIF(ventas.cliente, ''), 'Cliente Varios') as cliente_nombre"),
                DB::raw('SUM(detalle_ventas.cantidad * COALESCE(detalle_ventas.factor_conversion, 1)) as cant_comprada'),
                DB::raw('SUM(detalle_ventas.subtotal) as monto_comprado'),
                DB::raw('MAX(ventas.fecha) as ultima_compra')
            )
            ->groupBy('detalle_ventas.id_producto', 'cliente_nombre')
            ->orderBy('cant_comprada', 'desc')
            ->get()
            ->groupBy('id_producto');

        // 3. Catálogo de productos
        $query = Producto::with(['marca:id,nombre', 'categoria:id,nombre', 'unidad:id,nombre']);

        if (!empty($buscar)) {
            $palabras = array_filter(explode(' ', $buscar));
            $query->where(function($q) use ($palabras) {
                foreach ($palabras as $p) {
                    $q->where(function($sub) use ($p) {
                        $sub->where('nombre', 'LIKE', "%{$p}%")
                            ->orWhere('codigo', 'LIKE', "%{$p}%")
                            ->orWhereHas('marca', fn($qm) => $qm->where('nombre', 'LIKE', "%{$p}%"))
                            ->orWhereHas('categoria', fn($qc) => $qc->where('nombre', 'LIKE', "%{$p}%"));
                    });
                }
            });
            $filtrosDesc[] = 'Buscar: "' . $buscar . '"';
        }

        if (!empty($categoriaId)) {
            $query->where('id_categoria', $categoriaId);
        }

        $productos = $query->get();
        $ahora = now();

        // 4. Mapear cada producto con sus métricas financieras y comerciales
        $items = $productos->map(function($p) use ($ventasStats, $clientesAgrupados, $ahora) {
            $stat = $ventasStats->get($p->id);
            $cantVendida = $stat ? floatval($stat->total_cantidad) : 0.0;
            $ingresoTotal = $stat ? floatval($stat->total_monto) : 0.0;
            $ultimaVenta = $stat ? $stat->ultima_venta : null;
            $operaciones = $stat ? intval($stat->total_operaciones) : 0;

            $costoUnit = floatval($p->costo ?? 0);
            $precioVenta = floatval($p->precio_venta ?? 0);
            $stock = floatval($p->stock ?? 0);

            $costoTotal = $cantVendida * $costoUnit;
            $utilidadBruta = $ingresoTotal - $costoTotal;

            if ($ingresoTotal > 0) {
                $margenPct = $costoUnit > 0 ? round(($utilidadBruta / $ingresoTotal) * 100, 1) : 35.0;
                $costoDefinido = $costoUnit > 0;
            } elseif ($precioVenta > 0 && $costoUnit > 0) {
                $margenPct = round((($precioVenta - $costoUnit) / $precioVenta) * 100, 1);
                $costoDefinido = true;
            } else {
                $margenPct = 0.0;
                $costoDefinido = $costoUnit > 0;
            }

            $diasSinVenta = null;
            $ultimaVentaFmt = 'Sin ventas';
            if ($ultimaVenta) {
                $dt = Carbon::parse($ultimaVenta);
                $diasSinVenta = (int) $dt->diffInDays($ahora);
                $ultimaVentaFmt = $dt->format('d/m/Y');
            }

            // Clasificación comercial y rotación
            if ($cantVendida > 0) {
                if ($diasSinVenta !== null && $diasSinVenta <= 7 && $cantVendida >= 10) {
                    $estado = 'alta_rotacion';
                    $estadoBadge = 'Alta Rotación (Estrella)';
                    $estadoColor = 'success';
                } elseif ($margenPct >= 40) {
                    $estado = 'alta_rentabilidad';
                    $estadoBadge = 'Alta Rentabilidad';
                    $estadoColor = 'primary';
                } elseif ($costoDefinido && $margenPct < 15) {
                    $estado = 'bajo_margen';
                    $estadoBadge = 'Bajo Margen (< 15%)';
                    $estadoColor = 'danger';
                } else {
                    $estado = 'regular';
                    $estadoBadge = 'Rotación Regular';
                    $estadoColor = 'info';
                }
            } else {
                if ($stock > 0) {
                    $estado = 'estancado';
                    $estadoBadge = 'Estancado (Sin ventas)';
                    $estadoColor = 'warning';
                } else {
                    $estado = 'sin_movimiento';
                    $estadoBadge = 'Agotado (Sin stock)';
                    $estadoColor = 'secondary';
                }
            }

            $topClientesRaw = $clientesAgrupados->get($p->id, collect());
            $topClientes = $topClientesRaw->take(3)->map(function($c) {
                return [
                    'nombre' => $c->cliente_nombre,
                    'cantidad' => floatval($c->cant_comprada),
                    'monto' => floatval($c->monto_comprado),
                ];
            })->values()->all();

            $capitalInmovilizado = ($cantVendida == 0 && $stock > 0) ? ($stock * $costoUnit) : 0.0;

            return [
                'id'                   => $p->id,
                'codigo'               => $p->codigo ?? 'S/C',
                'nombre'               => $p->nombre,
                'marca'                => optional($p->marca)->nombre ?? 'Genérico',
                'categoria'            => optional($p->categoria)->nombre ?? 'General',
                'unidad'               => optional($p->unidad)->nombre ?? 'u.',
                'stock'                => $stock,
                'costo'                => $costoUnit,
                'costo_definido'       => $costoDefinido,
                'precio_venta'         => $precioVenta,
                'cant_vendida'         => $cantVendida,
                'ingreso_total'        => $ingresoTotal,
                'costo_total'          => $costoTotal,
                'utilidad_bruta'       => $utilidadBruta,
                'margen_pct'           => $margenPct,
                'operaciones'          => $operaciones,
                'ultima_venta'         => $ultimaVentaFmt,
                'dias_sin_venta'       => $diasSinVenta,
                'estado'               => $estado,
                'estado_badge'         => $estadoBadge,
                'estado_color'         => $estadoColor,
                'top_clientes'         => $topClientes,
                'total_clientes'       => $topClientesRaw->count(),
                'capital_inmovilizado' => $capitalInmovilizado,
            ];
        });

        // 5. Filtros por rotación y ordenamiento
        if ($estadoRotacion === 'top_vendidos') {
            $items = $items->filter(fn($i) => $i['cant_vendida'] > 0)->sortByDesc('cant_vendida');
            $filtrosDesc[] = 'Top Más Vendidos';
        } elseif ($estadoRotacion === 'alta_rentabilidad') {
            $items = $items->filter(fn($i) => $i['margen_pct'] >= 40 && $i['cant_vendida'] > 0)->sortByDesc('utilidad_bruta');
            $filtrosDesc[] = 'Alta Rentabilidad (Margen ≥ 40%)';
        } elseif ($estadoRotacion === 'bajo_margen') {
            $items = $items->filter(fn($i) => $i['margen_pct'] < 15 && $i['cant_vendida'] > 0)->sortBy('margen_pct');
            $filtrosDesc[] = 'Bajo Margen (< 15%)';
        } elseif ($estadoRotacion === 'estancados') {
            $items = $items->filter(fn($i) => $i['cant_vendida'] == 0 && $i['stock'] > 0)->sortByDesc('capital_inmovilizado');
            $filtrosDesc[] = 'Estancados (Sin ventas con Stock)';
        } elseif ($estadoRotacion === 'sin_costo') {
            $items = $items->filter(fn($i) => !$i['costo_definido']);
            $filtrosDesc[] = 'Sin Costo Registrado';
        } else {
            if ($orden === 'utilidad_desc') {
                $items = $items->sortByDesc('utilidad_bruta');
            } elseif ($orden === 'margen_desc') {
                $items = $items->sortByDesc('margen_pct');
            } elseif ($orden === 'estancados') {
                $items = $items->sortByDesc('capital_inmovilizado');
            } elseif ($orden === 'nombre_asc') {
                $items = $items->sortBy('nombre');
            } else {
                $items = $items->sortByDesc('cant_vendida');
            }
        }

        $itemsList = $items->values();

        // 6. KPIs consolidados
        $totalIngresoGlobal = $itemsList->sum('ingreso_total');
        $totalCostoGlobal = $itemsList->sum('costo_total');
        $totalUtilidadGlobal = $itemsList->sum('utilidad_bruta');
        $margenPromedioGlobal = $totalIngresoGlobal > 0 ? round(($totalUtilidadGlobal / $totalIngresoGlobal) * 100, 1) : 0.0;
        $totalCantVendidaGlobal = $itemsList->sum('cant_vendida');
        $prodsConVenta = $itemsList->where('cant_vendida', '>', 0)->count();
        $prodsEstancados = $itemsList->where('cant_vendida', 0)->where('stock', '>', 0)->count();
        $capitalEstancadoTotal = $itemsList->where('cant_vendida', 0)->where('stock', '>', 0)->sum('capital_inmovilizado');

        $totales = [
            'ingreso_total'       => $totalIngresoGlobal,
            'costo_total'         => $totalCostoGlobal,
            'utilidad_total'      => $totalUtilidadGlobal,
            'margen_promedio'     => $margenPromedioGlobal,
            'unidades_vendidas'   => $totalCantVendidaGlobal,
            'productos_con_venta' => $prodsConVenta,
            'productos_estancados'=> $prodsEstancados,
            'capital_estancado'   => $capitalEstancadoTotal,
            'total_productos'     => $itemsList->count(),
        ];

        return [$itemsList, $totales, $filtrosDesc, $fechaInicio, $fechaFin];
    }

    /**
     * Endpoint AJAX para cargar la tabla y KPIs de Rentabilidad.
     */
    public function rentabilidadAjax(Request $request)
    {
        ini_set('memory_limit', '512M');
        [$items, $totales, $filtrosDesc] = $this->getRentabilidadData($request);

        return response()->json([
            'ok'      => true,
            'totales' => $totales,
            'filtros' => $filtrosDesc,
            'items'   => $items,
        ]);
    }

    /**
     * Exporta el Análisis de Rentabilidad a Excel.
     */
    public function exportarRentabilidadExcel(Request $request)
    {
        ini_set('memory_limit', '512M');
        [$items, $totales, $filtrosDesc] = $this->getRentabilidadData($request);

        $filtros = [
            'descripcion' => !empty($filtrosDesc) ? implode(' | ', $filtrosDesc) : 'Análisis Completo de Rentabilidad'
        ];

        $nombreArchivo = 'Analisis_Rentabilidad_Rotacion_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(new RentabilidadExport($items, $totales, $filtros), $nombreArchivo);
    }

    /**
     * Detalle completo de clientes que han comprado un producto específico.
     */
    public function clientesRentabilidadAjax(Request $request)
    {
        $productoId = $request->input('producto_id');
        $periodo = $request->input('periodo', 'mes');

        switch ($periodo) {
            case 'hoy':
                $fechaInicio = Carbon::today()->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                break;
            case '7_dias':
                $fechaInicio = Carbon::today()->subDays(7)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                break;
            case '30_dias':
                $fechaInicio = Carbon::today()->subDays(30)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                break;
            case '90_dias':
                $fechaInicio = Carbon::today()->subDays(90)->startOfDay();
                $fechaFin = Carbon::today()->endOfDay();
                break;
            case 'anio':
                $fechaInicio = Carbon::today()->startOfYear();
                $fechaFin = Carbon::today()->endOfYear();
                break;
            case 'todo':
                $fechaInicio = Carbon::parse('2020-01-01')->startOfDay();
                $fechaFin = Carbon::now()->endOfDay();
                break;
            case 'mes':
            default:
                $mesInput = $request->input('mes');
                if ($mesInput && preg_match('/^\d{4}-\d{2}$/', $mesInput)) {
                    $fechaMes = Carbon::createFromFormat('Y-m', $mesInput);
                } else {
                    $fechaMes = Carbon::today();
                }
                $fechaInicio = $fechaMes->copy()->startOfMonth();
                $fechaFin = $fechaMes->copy()->endOfMonth();
                break;
        }

        $clientes = DB::table('detalle_ventas')
            ->join('ventas', 'detalle_ventas.id_venta', '=', 'ventas.id')
            ->leftJoin('clientes', 'ventas.id_cliente', '=', 'clientes.id')
            ->where('detalle_ventas.id_producto', $productoId)
            ->where('ventas.estado', '!=', 'Anulada')
            ->whereNull('ventas.comprobante_consolidado_id')
            ->whereBetween('ventas.fecha', [$fechaInicio, $fechaFin])
            ->select(
                DB::raw("COALESCE(NULLIF(clientes.nombre, ''), NULLIF(ventas.cliente, ''), 'Cliente Varios') as cliente_nombre"),
                'clientes.telefono',
                'clientes.direccion',
                DB::raw('COUNT(DISTINCT ventas.id) as compras_count'),
                DB::raw('SUM(detalle_ventas.cantidad * COALESCE(detalle_ventas.factor_conversion, 1)) as total_cantidad'),
                DB::raw('SUM(detalle_ventas.subtotal) as total_monto'),
                DB::raw('MAX(ventas.fecha) as ultima_compra')
            )
            ->groupBy('cliente_nombre', 'clientes.telefono', 'clientes.direccion')
            ->orderBy('total_cantidad', 'desc')
            ->get()
            ->map(function($c) {
                return [
                    'cliente'       => $c->cliente_nombre,
                    'telefono'      => $c->telefono ?? 'Sin teléfono',
                    'direccion'     => $c->direccion ?? 'Sin dirección',
                    'compras'       => (int) $c->compras_count,
                    'cantidad'      => floatval($c->total_cantidad),
                    'monto'         => floatval($c->total_monto),
                    'ultima_compra' => Carbon::parse($c->ultima_compra)->format('d/m/Y H:i'),
                ];
            });

        $producto = Producto::with(['marca', 'unidad'])->find($productoId);

        return response()->json([
            'ok'       => true,
            'producto' => $producto ? $producto->nombre : 'Producto',
            'codigo'   => $producto ? $producto->codigo : '',
            'marca'    => optional(optional($producto)->marca)->nombre ?? 'Genérico',
            'unidad'   => optional(optional($producto)->unidad)->nombre ?? 'u.',
            'clientes' => $clientes,
        ]);
    }
}