<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Cotizacion;
use App\Models\CotizacionTcHistorial;
use App\Models\DetalleCotizacion;
use App\Models\Producto;
use App\Models\TipoCambio;
use App\Services\TipoCambioService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CotizacionController extends Controller
{
    /**
     * Listado principal e historial de cotizaciones con KPIs y filtros.
     */
    public function index(Request $request)
    {
        $query = Cotizacion::with(['detalles', 'cliente', 'usuario', 'cotizacionOrigen', 'historialTc']);

        if ($request->filled('buscar')) {
            $term = trim($request->buscar);
            $query->where(function ($q) use ($term) {
                $q->where('numero_cotizacion', 'LIKE', "%{$term}%")
                  ->orWhere('destinatario_nombre', 'LIKE', "%{$term}%")
                  ->orWhere('destinatario_empresa', 'LIKE', "%{$term}%")
                  ->orWhere('destinatario_telefono', 'LIKE', "%{$term}%")
                  ->orWhere('destinatario_nit', 'LIKE', "%{$term}%");
            });
        }

        if ($request->filled('tipo')) {
            $query->where('tipo_cotizacion', $request->tipo);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('fecha', '>=', $request->fecha_desde);
        }
        if ($request->filled('fecha_hasta')) {
            $query->whereDate('fecha', '<=', $request->fecha_hasta);
        }

        $cotizaciones = $query->orderBy('id', 'desc')->paginate(15)->withQueryString();

        // KPIs del mes actual
        $inicioMes = Carbon::now()->startOfMonth();
        $finMes = Carbon::now()->endOfMonth();

        $totalMes = Cotizacion::whereBetween('fecha', [$inicioMes, $finMes])->count();
        $pendientesCount = Cotizacion::where('estado', 'pendiente')->count();
        $enviadasAprobadasCount = Cotizacion::whereIn('estado', ['enviada', 'aprobada'])
            ->whereBetween('fecha', [$inicioMes, $finMes])
            ->count();
        $tipoCambio = app(TipoCambioService::class)->actual();
        $tasaHoy = floatval($tipoCambio->tasa_venta ?? 3.60);
        $monedaSistema = Configuracion::monedaPrincipal();

        $cotsMesMonto = Cotizacion::whereBetween('fecha', [$inicioMes, $finMes])
            ->where('estado', '!=', 'rechazada')
            ->get(['moneda', 'total', 'tasa_cambio_aplicada']);

        $montoCotizadoMes = round($cotsMesMonto->sum(function ($c) use ($monedaSistema, $tasaHoy) {
            $t = floatval($c->total ?? 0);
            $monC = strtoupper($c->moneda ?? 'BOB');
            if ($monC === $monedaSistema) {
                return $t;
            }
            $tc = floatval($c->tasa_cambio_aplicada ?? $tasaHoy);
            if ($tc <= 0) {
                $tc = $tasaHoy > 0 ? $tasaHoy : 3.60;
            }
            return ($monedaSistema === 'BOB' && $monC === 'PEN') ? ($t * $tc) : ($t / $tc);
        }), 2);

        $empresa = $this->datosEmpresa();

        // Historial cronológico diario del Tipo de Cambio + cantidad de cotizaciones por día
        $cotsPorDia = Cotizacion::selectRaw('DATE(fecha) as dia, COUNT(*) as total')
            ->groupByRaw('DATE(fecha)')
            ->pluck('total', 'dia')
            ->toArray();

        $tasasDb = TipoCambio::where('moneda_origen', 'BOB')
            ->where('moneda_destino', 'PEN')
            ->orderBy('consultado_en', 'desc')
            ->orderBy('id', 'desc')
            ->take(40)
            ->get();

        $historialTcDiario = [];
        foreach ($tasasDb as $idx => $tcRow) {
            $anterior = $tasasDb[$idx + 1] ?? null;
            $delta = $anterior ? round(floatval($tcRow->tasa_venta) - floatval($anterior->tasa_venta), 4) : 0.0;
            $diaKey = $tcRow->consultado_en ? Carbon::parse($tcRow->consultado_en)->format('Y-m-d') : '';

            $historialTcDiario[] = [
                'fecha'         => $tcRow->consultado_en ? Carbon::parse($tcRow->consultado_en)->format('d/m/Y H:i') : '—',
                'dia'           => $diaKey ? Carbon::parse($diaKey)->format('d/m/Y') : '—',
                'tasa_venta'    => floatval($tcRow->tasa_venta),
                'tasa_compra'   => floatval($tcRow->tasa_compra ?? 0),
                'delta'         => $delta,
                'fuente'        => $tcRow->fuente === 'ragnar_api' ? 'Ragnar Capital' : ucfirst($tcRow->fuente ?? 'Manual'),
                'cots_del_dia'  => intval($cotsPorDia[$diaKey] ?? 0),
            ];
        }

        // Análisis comparativo de cotizaciones recientes frente al TC de hoy (para decidir mantener o recotizar)
        $cotizacionesComparativa = Cotizacion::with(['detalles'])
            ->whereIn('estado', ['pendiente', 'enviada', 'aprobada'])
            ->orderBy('id', 'desc')
            ->take(60)
            ->get()
            ->map(function ($cot) use ($tasaHoy) {
                $analisis = $cot->analizarConvenienciaTcActual($tasaHoy);
                $nombresProductos = $cot->detalles->pluck('nombre_producto')->implode(' | ');
                return [
                    'cotizacion' => $cot,
                    'analisis'   => $analisis,
                    'productos'  => $nombresProductos,
                ];
            });

        $convieneRecotizarCount = $cotizacionesComparativa
            ->filter(fn ($row) => ($row['analisis']['estado'] ?? '') === 'recotizar')
            ->count();

        return view('cotizaciones.index', compact(
            'cotizaciones',
            'totalMes',
            'pendientesCount',
            'enviadasAprobadasCount',
            'montoCotizadoMes',
            'empresa',
            'tipoCambio',
            'tasaHoy',
            'historialTcDiario',
            'cotizacionesComparativa',
            'convieneRecotizarCount'
        ));
    }

    /**
     * Constructor interactivo para crear una nueva cotización.
     */
    public function create()
    {
        $categorias = Categoria::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre', 'asc')->get();
        $tipoCambio = app(TipoCambioService::class)->actual();
        $numeroSugerido = $this->generarNumeroCotizacion();

        return view('cotizaciones.form', [
            'cotizacion' => null,
            'cotizacionOrigen' => null,
            'itemsIniciales' => [],
            'categorias' => $categorias,
            'clientes' => $clientes,
            'tipoCambio' => $tipoCambio,
            'numeroSugerido' => $numeroSugerido,
        ]);
    }

    /** Búsqueda bajo demanda del catálogo usado por crear, editar y recotizar. */
    public function buscarProductos(Request $request)
    {
        $termino = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $termino = preg_replace('/[^\p{L}\p{N}\s\-]+/u', ' ', $termino);
        $palabras = preg_split('/\s+/u', $termino, -1, PREG_SPLIT_NO_EMPTY);
        if (mb_strlen($termino) < 2 || empty($palabras)) {
            return response()->json(['productos' => []]);
        }

        $query = Producto::with(['marca', 'unidad', 'unidadSecundaria']);
        $categoriaId = $request->query('categoria');
        if (is_scalar($categoriaId) && ctype_digit((string) $categoriaId)) {
            $query->where('id_categoria', (int) $categoriaId);
        }

        foreach ($palabras as $palabra) {
            $variantes = [$palabra];
            if (preg_match('/ces$/iu', $palabra)) {
                $variantes[] = preg_replace('/ces$/iu', 'z', $palabra);
            }
            if (mb_strlen($palabra) > 4 && preg_match('/es$/iu', $palabra)) {
                $variantes[] = mb_substr($palabra, 0, -2);
            }
            if (mb_strlen($palabra) > 3 && preg_match('/s$/iu', $palabra)) {
                $variantes[] = mb_substr($palabra, 0, -1);
            } elseif (preg_match('/z$/iu', $palabra)) {
                $variantes[] = preg_replace('/z$/iu', 'ces', $palabra);
            } elseif (preg_match('/[aeiouáéíóú]$/iu', $palabra)) {
                $variantes[] = $palabra . 's';
            } elseif (mb_strlen($palabra) > 2) {
                $variantes[] = $palabra . 'es';
            }
            $variantes = array_unique(array_filter($variantes));

            $query->where(function ($coincidencias) use ($variantes) {
                foreach ($variantes as $variante) {
                    $coincidencias->orWhere('nombre', 'LIKE', '%' . $variante . '%')
                        ->orWhere('codigo', 'LIKE', '%' . $variante . '%')
                        ->orWhereHas('marca', function ($marca) use ($variante) {
                            $marca->where('nombre', 'LIKE', '%' . $variante . '%');
                        });
                }
            });
        }

        $productos = $query->orderBy('nombre')->get()->map(function ($producto) {
            $tieneSecundaria = $producto->tieneUnidadSecundaria();
            return [
                'id' => $producto->id,
                'codigo' => $producto->codigo ?? '',
                'nombre' => $producto->nombre,
                'marca' => optional($producto->marca)->nombre ?? 'Genérico',
                'categoria_id' => $producto->id_categoria,
                'stock' => intval($producto->stock ?? 0),
                'unidad_base' => optional($producto->unidad)->nombre ?? 'Pieza',
                'precio_venta_base' => floatval($producto->precio_venta ?? 0),
                'precio_cliente_base' => ($producto->precio_cliente !== null && floatval($producto->precio_cliente) > 0)
                    ? floatval($producto->precio_cliente)
                    : floatval($producto->precio_venta ?? 0),
                'tiene_secundaria' => $tieneSecundaria,
                'unidad_secundaria' => $tieneSecundaria ? (optional($producto->unidadSecundaria)->nombre ?? 'Paquete') : '',
                'precio_venta_secundario' => $tieneSecundaria ? floatval($producto->getPrecioSecundarioPara('Ocasional')) : 0,
                'precio_cliente_secundario' => $tieneSecundaria ? floatval($producto->getPrecioSecundarioPara('Regular')) : 0,
                'media_caja' => $producto->mediaCaja(),
            ];
        });

        return response()->json(['productos' => $productos]);
    }

    /**
     * Crea una nueva cotización basada en una existente, reajustando sus precios al TC actual de hoy.
     */
    public function recotizar($id)
    {
        $origen = Cotizacion::with('detalles')->findOrFail($id);

        $categorias = Categoria::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre', 'asc')->get();
        $tipoCambio = app(TipoCambioService::class)->actual();
        $tasaHoy = floatval($tipoCambio->tasa_venta ?? 3.60);
        $tasaVieja = floatval($origen->tasa_cambio_aplicada ?? $tasaHoy);

        // Si varió el TC del Sol: en BOB ajustamos proporcionalmente (tasaHoy/tasaVieja), en PEN ajustamos (tasaVieja/tasaHoy)
        $factorReajuste = 1.0;
        if ($tasaVieja > 0 && $tasaHoy > 0 && abs($tasaHoy - $tasaVieja) >= 0.0001) {
            $factorReajuste = ($origen->moneda === 'BOB')
                ? ($tasaHoy / $tasaVieja)
                : ($tasaVieja / $tasaHoy);
        }

        $itemsIniciales = $origen->detalles->map(function ($d, $idx) use ($factorReajuste) {
            $puNuevo = round(floatval($d->precio_unitario) * $factorReajuste, 2);
            return [
                'key'             => $d->id_producto ? ('prod_' . $d->id_producto . '_' . uniqid()) : ('ext_' . $idx . '_' . uniqid()),
                'id_producto'     => $d->id_producto,
                'codigo'          => $d->codigo_producto ?? '',
                'nombre'          => $d->nombre_producto,
                'unidad'          => $d->unidad_medida ?? 'Pieza',
                'es_externo'      => (bool) $d->es_externo,
                'cantidad'        => floatval($d->cantidad),
                'precio_unitario' => $puNuevo,
            ];
        })->values()->all();

        $numeroSugerido = $this->generarNumeroCotizacion();

        return view('cotizaciones.form', [
            'cotizacion'       => null,
            'cotizacionOrigen' => $origen,
            'itemsIniciales'   => $itemsIniciales,
            'categorias'       => $categorias,
            'clientes'         => $clientes,
            'tipoCambio'       => $tipoCambio,
            'numeroSugerido'   => $numeroSugerido,
        ]);
    }

    /**
     * Guarda una nueva cotización y sus ítems.
     */
    public function store(Request $request)
    {
        $validated = $this->validarSolicitud($request);
        $peruActivo = Configuracion::modalidadPeruActiva();
        $tcActual = app(TipoCambioService::class)->actual();
        $tasaAplicada = (float) ($validated['tasa_cambio_aplicada'] ?? $tcActual->tasa_venta);
        $esManual = $peruActivo && ($validated['modo_tc'] ?? null) === 'manual'
            && isset($validated['tasa_cambio_aplicada']);

        if ($peruActivo && !$esManual) {
            $tcActual = $this->verificarTasaCotizacion($request, $tasaAplicada);
            $tasaAplicada = (float) $tcActual->tasa_venta;
        }

        try {
            $cotizacion = DB::transaction(function () use ($request, $validated, $peruActivo, $tcActual, $tasaAplicada, $esManual) {
                $numero = trim($request->input('numero_cotizacion') ?: '');
                if ($numero === '' || Cotizacion::where('numero_cotizacion', $numero)->exists()) {
                    $numero = $this->generarNumeroCotizacion();
                }

                $moneda = $peruActivo ? $validated['moneda'] : 'BOB';
                $simbolo = $moneda === 'PEN' ? 'S/' : 'Bs.';
                $tcFuente = $esManual
                    ? 'Manual en Cotización'
                    : ($tcActual->fuente === 'ragnar_api' ? 'Ragnar Capital' : ucfirst($tcActual->fuente ?? 'Sistema'));
                $tcFechaRef = $esManual ? now() : ($tcActual->consultado_en ?? now());

                $descuento = max(0, floatval($request->input('descuento', 0)));
                $subtotal = 0;

                foreach ($validated['items'] as $item) {
                    $cant = floatval($item['cantidad']);
                    $pu = floatval($item['precio_unitario']);
                    $subtotal += round($cant * $pu, 2);
                }

                $descuento = min($descuento, $subtotal);
                $total = max(0, round($subtotal - $descuento, 2));

                $origenId = $request->filled('cotizacion_origen_id') && Cotizacion::where('id', intval($request->cotizacion_origen_id))->exists()
                    ? intval($request->cotizacion_origen_id)
                    : null;

                $cotizacion = Cotizacion::create([
                    'numero_cotizacion'     => $numero,
                    'fecha'                 => $request->filled('fecha') ? Carbon::parse($request->fecha) : now(),
                    'valida_hasta'          => $request->filled('valida_hasta') ? Carbon::parse($request->valida_hasta)->toDateString() : now()->addDays(7)->toDateString(),
                    'tipo_cotizacion'       => $validated['tipo_cotizacion'],
                    'id_cliente'            => $request->filled('id_cliente') ? intval($request->id_cliente) : null,
                    'destinatario_nombre'   => trim($validated['destinatario_nombre']),
                    'destinatario_empresa'  => $request->filled('destinatario_empresa') ? trim($request->destinatario_empresa) : null,
                    'destinatario_nit'      => $request->filled('destinatario_nit') ? trim($request->destinatario_nit) : null,
                    'destinatario_telefono' => $request->filled('destinatario_telefono') ? trim($request->destinatario_telefono) : null,
                    'destinatario_direccion'=> $request->filled('destinatario_direccion') ? trim($request->destinatario_direccion) : null,
                    'moneda'                => $moneda,
                    'simbolo_moneda'        => $simbolo,
                    'tasa_cambio_aplicada'  => $tasaAplicada,
                    'tasa_compra_referencia'=> floatval($tcActual->tasa_compra ?? 0) ?: null,
                    'tc_fuente'             => $tcFuente,
                    'tc_fecha_referencia'   => $tcFechaRef,
                    'mostrar_equivalente'   => $request->has('mostrar_equivalente') ? ($request->boolean('mostrar_equivalente')) : true,
                    'subtotal'              => $subtotal,
                    'descuento'             => $descuento,
                    'total'                 => $total,
                    'condiciones'           => $request->filled('condiciones') ? trim($request->condiciones) : null,
                    'observaciones'         => $request->filled('observaciones') ? trim($request->observaciones) : null,
                    'estado'                => $request->input('accion_post') === 'whatsapp' ? 'enviada' : 'pendiente',
                    'id_usuario'            => Auth::id() ?? 1,
                    'cotizacion_origen_id'  => $origenId,
                ]);

                $this->guardarDetalles($cotizacion, $validated['items']);
                $this->registrarSnapshotTc(
                    $cotizacion,
                    $tcFuente,
                    $origenId ? 'Recotización con TC actualizado' : 'Cotización inicial emitida'
                );

                return $cotizacion;
            });

            return $this->redirigirSegunAccion($cotizacion, $request->input('accion_post', 'guardar'), '¡Cotización ' . $cotizacion->numero_cotizacion . ' creada exitosamente!');
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo guardar la cotización: ' . $e->getMessage())->withInput();
        }
    }

    /**
     * Formulario de edición para modificar una cotización existente.
     */
    public function edit($id)
    {
        $cotizacion = Cotizacion::with('detalles')->findOrFail($id);

        $categorias = Categoria::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre', 'asc')->get();
        $tipoCambio = app(TipoCambioService::class)->actual();

        $itemsIniciales = $cotizacion->detalles->map(function ($d) {
            return [
                'key' => $d->id_producto ? ('prod_' . $d->id_producto . '_' . uniqid()) : ('ext_' . $d->id),
                'id_producto' => $d->id_producto,
                'codigo' => $d->codigo_producto ?? '',
                'nombre' => $d->nombre_producto,
                'unidad' => $d->unidad_medida ?? 'Pieza',
                'es_externo' => (bool) $d->es_externo,
                'cantidad' => floatval($d->cantidad),
                'precio_unitario' => floatval($d->precio_unitario),
            ];
        })->values()->all();

        return view('cotizaciones.form', [
            'cotizacion' => $cotizacion,
            'cotizacionOrigen' => $cotizacion->cotizacionOrigen,
            'itemsIniciales' => $itemsIniciales,
            'categorias' => $categorias,
            'clientes' => $clientes,
            'tipoCambio' => $tipoCambio,
            'numeroSugerido' => $cotizacion->numero_cotizacion,
        ]);
    }

    /**
     * Actualiza una cotización existente.
     */
    public function update(Request $request, $id)
    {
        $cotizacion = Cotizacion::findOrFail($id);
        $validated = $this->validarSolicitud($request);
        $tasaAplicada = (float) ($validated['tasa_cambio_aplicada'] ?? $cotizacion->tasa_cambio_aplicada ?? 3.6);
        $tcVerificado = null;
        if (Configuracion::modalidadPeruActiva() && ($validated['modo_tc'] ?? null) === 'ragnar') {
            $tcVerificado = $this->verificarTasaCotizacion($request, $tasaAplicada);
            $tasaAplicada = (float) $tcVerificado->tasa_venta;
        }

        try {
            DB::transaction(function () use ($request, $validated, $cotizacion, $tasaAplicada, $tcVerificado) {
                $tasaAnterior = floatval($cotizacion->tasa_cambio_aplicada ?? 0);
                $totalAnterior = floatval($cotizacion->total ?? 0);
                $monedaAnterior = $cotizacion->moneda;

                $peruActivo = \App\Models\Configuracion::modalidadPeruActiva();
                $moneda = $peruActivo ? $validated['moneda'] : 'BOB';
                $simbolo = $moneda === 'PEN' ? 'S/' : 'Bs.';
                $tasaCambioCambio = abs($tasaAplicada - $tasaAnterior) >= 0.0001;

                $tcFuente = $tasaCambioCambio
                    ? ($tcVerificado ? 'Ragnar Capital' : 'Manual en Edición')
                    : ($cotizacion->tc_fuente ?: 'Ragnar Capital');
                $tcFechaRef = $tasaCambioCambio
                    ? ($tcVerificado?->consultado_en ?? now())
                    : ($cotizacion->tc_fecha_referencia ?? now());

                $descuento = max(0, floatval($request->input('descuento', 0)));
                $subtotal = 0;

                foreach ($validated['items'] as $item) {
                    $cant = floatval($item['cantidad']);
                    $pu = floatval($item['precio_unitario']);
                    $subtotal += round($cant * $pu, 2);
                }

                $descuento = min($descuento, $subtotal);
                $total = max(0, round($subtotal - $descuento, 2));

                $cotizacion->update([
                    'valida_hasta'          => $request->filled('valida_hasta') ? Carbon::parse($request->valida_hasta)->toDateString() : $cotizacion->valida_hasta,
                    'tipo_cotizacion'       => $validated['tipo_cotizacion'],
                    'id_cliente'            => $request->filled('id_cliente') ? intval($request->id_cliente) : null,
                    'destinatario_nombre'   => trim($validated['destinatario_nombre']),
                    'destinatario_empresa'  => $request->filled('destinatario_empresa') ? trim($request->destinatario_empresa) : null,
                    'destinatario_nit'      => $request->filled('destinatario_nit') ? trim($request->destinatario_nit) : null,
                    'destinatario_telefono' => $request->filled('destinatario_telefono') ? trim($request->destinatario_telefono) : null,
                    'destinatario_direccion'=> $request->filled('destinatario_direccion') ? trim($request->destinatario_direccion) : null,
                    'moneda'                => $moneda,
                    'simbolo_moneda'        => $simbolo,
                    'tasa_cambio_aplicada'  => $tasaAplicada,
                    'tasa_compra_referencia'=> $tcVerificado?->tasa_compra ?? $cotizacion->tasa_compra_referencia,
                    'tc_fuente'             => $tcFuente,
                    'tc_fecha_referencia'   => $tcFechaRef,
                    'mostrar_equivalente'   => $request->has('mostrar_equivalente') ? ($request->boolean('mostrar_equivalente')) : false,
                    'subtotal'              => $subtotal,
                    'descuento'             => $descuento,
                    'total'                 => $total,
                    'condiciones'           => $request->filled('condiciones') ? trim($request->condiciones) : null,
                    'observaciones'         => $request->filled('observaciones') ? trim($request->observaciones) : null,
                ]);

                $cotizacion->detalles()->delete();
                $this->guardarDetalles($cotizacion, $validated['items']);

                if ($tasaCambioCambio || abs($total - $totalAnterior) >= 0.01 || $moneda !== $monedaAnterior || $cotizacion->historialTc()->count() === 0) {
                    $motivo = $tasaCambioCambio
                        ? 'Actualización de tipo de cambio'
                        : 'Actualización de cotización';
                    $this->registrarSnapshotTc($cotizacion, $tcFuente, $motivo);
                }
            });

            return $this->redirigirSegunAccion($cotizacion, $request->input('accion_post', 'guardar'), '¡Cotización ' . $cotizacion->numero_cotizacion . ' actualizada con éxito!');
        } catch (\Throwable $e) {
            return back()->with('error', 'No se pudo actualizar la cotización: ' . $e->getMessage())->withInput();
        }
    }

    private function verificarTasaCotizacion(Request $request, float $tasaMostrada): TipoCambio
    {
        $registro = app(TipoCambioService::class)->actualizarDesdeApi();
        if (!$registro) {
            throw ValidationException::withMessages([
                'tasa_cambio_aplicada' => 'No se pudo verificar el tipo de cambio con Ragnar. Tus datos se conservaron. Vuelve a intentar.',
            ]);
        }

        if (round($tasaMostrada, 4) !== (float) $registro->tasa_venta) {
            $request->merge(['tasa_cambio_aplicada' => $registro->tasa_venta]);

            throw ValidationException::withMessages([
                'tasa_cambio_aplicada' => sprintf(
                    'Ragnar cambió la tasa de Bs. %.4f a Bs. %s por sol. Revisa los importes y confirma el guardado.',
                    $tasaMostrada,
                    $registro->tasa_venta,
                ),
            ]);
        }

        return $registro;
    }

    /**
     * Detalle completo en JSON para modales de vista rápida y WhatsApp.
     */
    public function show($id)
    {
        $cotizacion = Cotizacion::with(['detalles', 'cliente', 'usuario', 'cotizacionOrigen', 'historialTc.usuario'])->findOrFail($id);
        $empresa = $this->datosEmpresa();
        $mensajeWa = $cotizacion->construirMensajeWhatsApp($empresa);
        $telefonoWa = $cotizacion->telefonoWhatsApp();
        $equiv = $cotizacion->convertirAOtraMoneda();
        $tipoCambio = app(TipoCambioService::class)->actual();
        $analisisTc = $cotizacion->analizarConvenienciaTcActual(floatval($tipoCambio->tasa_venta ?? 3.60));

        return response()->json([
            'success'               => true,
            'id'                    => $cotizacion->id,
            'numero_cotizacion'     => $cotizacion->numero_cotizacion,
            'fecha'                 => $cotizacion->fecha ? $cotizacion->fecha->format('d/m/Y H:i') : '',
            'valida_hasta'          => $cotizacion->valida_hasta ? $cotizacion->valida_hasta->format('d/m/Y') : 'Sin vencimiento',
            'tipo_cotizacion'       => $cotizacion->tipo_cotizacion,
            'tipo_label'            => $cotizacion->tipo_cotizacion === 'tienda_externa' ? 'Tienda Externa' : 'Cliente',
            'destinatario_nombre'   => $cotizacion->destinatario_nombre,
            'destinatario_empresa'  => $cotizacion->destinatario_empresa,
            'destinatario_nit'      => $cotizacion->destinatario_nit,
            'destinatario_telefono' => $cotizacion->destinatario_telefono,
            'destinatario_direccion'=> $cotizacion->destinatario_direccion,
            'moneda'                => $cotizacion->moneda,
            'simbolo_moneda'        => $cotizacion->simbolo_moneda,
            'tasa_cambio_aplicada'  => $cotizacion->tasa_cambio_aplicada ? floatval($cotizacion->tasa_cambio_aplicada) : null,
            'tasa_compra_referencia'=> $cotizacion->tasa_compra_referencia ? floatval($cotizacion->tasa_compra_referencia) : null,
            'tc_fuente'             => $cotizacion->tc_fuente ?: 'Ragnar Capital',
            'tc_fecha_referencia'   => $cotizacion->tc_fecha_referencia ? $cotizacion->tc_fecha_referencia->format('d/m/Y H:i') : ($cotizacion->fecha ? $cotizacion->fecha->format('d/m/Y H:i') : ''),
            'analisis_tc'           => $analisisTc,
            'editar_url'            => route('cotizaciones.edit', $cotizacion->id),
            'recotizar_url'         => route('cotizaciones.recotizar', $cotizacion->id),
            'cotizacion_origen'     => $cotizacion->cotizacionOrigen ? [
                'id'     => $cotizacion->cotizacionOrigen->id,
                'numero' => $cotizacion->cotizacionOrigen->numero_cotizacion,
            ] : null,
            'historial_tc'          => $cotizacion->historialTc->map(function ($h) {
                return [
                    'fecha'               => $h->registrado_en ? $h->registrado_en->format('d/m/Y H:i') : '',
                    'tasa_venta'          => floatval($h->tasa_venta),
                    'tasa_compra'         => $h->tasa_compra ? floatval($h->tasa_compra) : null,
                    'moneda'              => $h->moneda,
                    'total_cotizado'      => floatval($h->total_cotizado),
                    'equivalente_opuesto' => $h->equivalente_opuesto !== null ? floatval($h->equivalente_opuesto) : null,
                    'fuente'              => $h->fuente,
                    'motivo'              => $h->motivo,
                    'usuario'             => optional($h->usuario)->name ?? 'Sistema',
                ];
            })->values(),
            'mostrar_equivalente'   => (bool) $cotizacion->mostrar_equivalente,
            'equivalente_monto'     => $equiv,
            'equivalente_simbolo'   => $cotizacion->simboloOtraMoneda(),
            'subtotal'              => floatval($cotizacion->subtotal),
            'descuento'             => floatval($cotizacion->descuento),
            'total'                 => floatval($cotizacion->total),
            'condiciones'           => $cotizacion->condiciones,
            'observaciones'         => $cotizacion->observaciones,
            'estado'                => $cotizacion->estado,
            'usuario'               => optional($cotizacion->usuario)->name ?? 'Usuario',
            'telefono_wa'           => $telefonoWa,
            'mensaje_wa'            => $mensajeWa,
            'pdf_url'               => route('cotizaciones.pdf', $cotizacion->id),
            'imprimir_url'          => route('cotizaciones.imprimir', $cotizacion->id),
            'detalles'              => $cotizacion->detalles->map(function ($d) {
                return [
                    'codigo'          => $d->codigo_producto ?: '—',
                    'nombre'          => $d->nombre_producto,
                    'unidad'          => $d->unidad_medida,
                    'es_externo'      => (bool) $d->es_externo,
                    'cantidad'        => floatval($d->cantidad),
                    'precio_unitario' => floatval($d->precio_unitario),
                    'subtotal'        => floatval($d->subtotal),
                ];
            }),
        ]);
    }

    /**
     * Cambia el estado de una cotización.
     */
    public function cambiarEstado(Request $request, $id)
    {
        $validated = $request->validate([
            'estado' => 'required|in:pendiente,enviada,aprobada,rechazada,vencida',
        ], [
            'estado.required' => 'Selecciona un estado para la cotización.',
            'estado.in' => 'Selecciona un estado válido para la cotización.',
        ]);

        $cotizacion = Cotizacion::findOrFail($id);
        $cotizacion->estado = $validated['estado'];
        $cotizacion->save();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'estado'  => $cotizacion->estado,
                'message' => 'Estado actualizado.',
            ]);
        }

        return back()->with('success', "Estado de {$cotizacion->numero_cotizacion} actualizado a " . ucfirst($cotizacion->estado) . '.');
    }

    /**
     * Elimina una cotización.
     */
    public function destroy($id)
    {
        $cotizacion = Cotizacion::findOrFail($id);
        $num = $cotizacion->numero_cotizacion;
        $cotizacion->delete();

        return redirect()->route('cotizaciones.index')->with('success', "Cotización {$num} eliminada correctamente.");
    }

    /**
     * Genera y transmite el PDF profesional con el logo oficial configurado.
     */
    public function pdf($id)
    {
        $cotizacion = Cotizacion::with(['detalles', 'cliente', 'usuario'])->findOrFail($id);
        $empresa = $this->datosEmpresa();
        $logoBase64 = $this->obtenerLogoBase64();

        $pdf = Pdf::loadView('cotizaciones.pdf', compact('cotizacion', 'empresa', 'logoBase64'));
        $pdf->setPaper('letter', 'portrait');

        return $pdf->stream('Cotizacion_' . $cotizacion->numero_cotizacion . '.pdf');
    }

    /**
     * Vista optimizada de impresión directa con logo oficial de empresa.
     */
    public function imprimir($id)
    {
        $cotizacion = Cotizacion::with(['detalles', 'cliente', 'usuario'])->findOrFail($id);
        $empresa = $this->datosEmpresa();
        $logoBase64 = $this->obtenerLogoBase64();

        return view('cotizaciones.imprimir', compact('cotizacion', 'empresa', 'logoBase64'));
    }

    // ========================================================
    // HELPERS INTERNOS PRIVADOS
    // ========================================================

    private function validarSolicitud(Request $request): array
    {
        return $request->validate([
            'tipo_cotizacion'         => 'required|in:cliente,tienda_externa',
            'destinatario_nombre'     => 'required|string|max:255',
            'destinatario_empresa'    => 'nullable|string|max:255',
            'destinatario_nit'        => 'nullable|string|max:50',
            'destinatario_telefono'   => 'nullable|string|max:50',
            'destinatario_direccion'  => 'nullable|string|max:255',
            'moneda'                  => 'required|in:BOB,PEN',
            'tasa_cambio_aplicada'    => 'nullable|numeric|min:0.01|max:9999',
            'modo_tc'                => 'nullable|in:ragnar,manual,conservar',
            'descuento'               => 'nullable|numeric|min:0',
            'condiciones'             => 'nullable|string|max:255',
            'observaciones'           => 'nullable|string|max:1000',
            'items'                   => 'required|array|min:1',
            'items.*.nombre'          => 'required|string|max:255',
            'items.*.cantidad'        => 'required|numeric|min:0.01',
            'items.*.precio_unitario' => 'required|numeric|min:0',
            'items.*.unidad'          => 'nullable|string|max:50',
            'items.*.codigo'          => 'nullable|string|max:50',
            'items.*.id_producto'     => 'nullable|integer',
            'items.*.es_externo'      => 'nullable',
        ], [
            'destinatario_nombre.required' => 'Ingresa el nombre del cliente o contacto de la tienda.',
            'items.required'               => 'Agrega al menos un producto o ítem a la cotización.',
            'items.min'                    => 'La cotización debe incluir al menos un producto.',
        ]);
    }

    private function guardarDetalles(Cotizacion $cotizacion, array $items): void
    {
        foreach ($items as $item) {
            $cant = floatval($item['cantidad']);
            $pu = floatval($item['precio_unitario']);
            $idProd = !empty($item['id_producto']) ? intval($item['id_producto']) : null;

            // Verificar que el producto aún exista si viene vinculado
            if ($idProd !== null && !Producto::where('id', $idProd)->exists()) {
                $idProd = null;
            }

            DetalleCotizacion::create([
                'id_cotizacion'   => $cotizacion->id,
                'id_producto'     => $idProd,
                'codigo_producto' => !empty($item['codigo']) ? trim($item['codigo']) : null,
                'nombre_producto' => trim($item['nombre']),
                'unidad_medida'   => !empty($item['unidad']) ? trim($item['unidad']) : 'Pieza',
                'es_externo'      => !empty($item['es_externo']) || $idProd === null,
                'cantidad'        => $cant,
                'precio_unitario' => $pu,
                'subtotal'        => round($cant * $pu, 2),
            ]);
        }
    }

    private function redirigirSegunAccion(Cotizacion $cotizacion, string $accion, string $mensaje)
    {
        $redirect = redirect()->route('cotizaciones.index')
            ->with('success', $mensaje)
            ->with('cotizacion_guardada_id', $cotizacion->id);

        if ($accion === 'pdf') {
            return $redirect->with('abrir_pdf_id', $cotizacion->id);
        }
        if ($accion === 'imprimir') {
            return $redirect->with('abrir_print_id', $cotizacion->id);
        }
        if ($accion === 'whatsapp') {
            return $redirect->with('abrir_wa_id', $cotizacion->id);
        }

        return $redirect->with('abrir_exito_id', $cotizacion->id);
    }

    private function registrarSnapshotTc(Cotizacion $cotizacion, string $fuente, string $motivo): void
    {
        $tasa = floatval($cotizacion->tasa_cambio_aplicada ?? 0);
        if ($tasa <= 0) {
            return;
        }

        CotizacionTcHistorial::create([
            'id_cotizacion'       => $cotizacion->id,
            'moneda'              => $cotizacion->moneda,
            'tasa_venta'          => $tasa,
            'tasa_compra'         => $cotizacion->tasa_compra_referencia,
            'total_cotizado'      => floatval($cotizacion->total ?? 0),
            'equivalente_opuesto' => $cotizacion->convertirAOtraMoneda(),
            'fuente'              => $fuente,
            'motivo'              => $motivo,
            'id_usuario'          => Auth::id() ?? $cotizacion->id_usuario,
            'registrado_en'       => now(),
        ]);
    }

    private function generarNumeroCotizacion(): string
    {
        $ultimo = Cotizacion::lockForUpdate()->orderBy('id', 'desc')->first();
        $siguiente = $ultimo ? ($ultimo->id + 1) : 1;

        do {
            $codigo = 'COT-' . str_pad($siguiente, 6, '0', STR_PAD_LEFT);
            $existe = Cotizacion::where('numero_cotizacion', $codigo)->exists();
            if ($existe) {
                $siguiente++;
            }
        } while ($existe);

        return $codigo;
    }

    private function datosEmpresa(): array
    {
        return [
            'nombre'    => Configuracion::get('nombre_empresa', 'Distribuidora Guadalupe'),
            'nit'       => Configuracion::get('nit_empresa', ''),
            'telefono'  => Configuracion::get('telefono_empresa', ''),
            'direccion' => Configuracion::get('direccion_empresa', ''),
            'pie'       => Configuracion::get('pie_ticket', '¡Gracias por su preferencia!'),
        ];
    }

    /**
     * Obtiene el logo oficial en Base64 garantizando compatibilidad con DomPDF e Impresión,
     * sincronizado automáticamente con Configuración -> Actualizar Logo Oficial.
     */
    private function obtenerLogoBase64(): ?string
    {
        $rutas = [
            public_path('img/logo_white.png'),
            public_path('img/logo.png'),
            storage_path('app/public/img/logo_white.png'),
            storage_path('app/public/img/logo.png'),
        ];

        foreach ($rutas as $ruta) {
            if (file_exists($ruta) && is_readable($ruta)) {
                $data = @file_get_contents($ruta);
                if ($data !== false && strlen($data) > 0) {
                    $ext = strtolower(pathinfo($ruta, PATHINFO_EXTENSION));
                    $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : 'image/png';
                    return 'data:' . $mime . ';base64,' . base64_encode($data);
                }
            }
        }

        return null;
    }
}
