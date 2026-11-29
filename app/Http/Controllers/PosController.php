<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Producto;
use App\Models\Venta;
use App\Models\DetalleVenta;
use App\Models\Movimiento;
use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\ArqueoCaja;
use App\Models\PagoVenta;
use App\Models\MovimientoCaja;
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Models\SerieComprobante;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class PosController extends Controller
{
    public function index(Request $request)
    {
        $productos = Producto::with(['marca', 'unidad', 'unidadSecundaria', 'categoria'])
            ->where('stock', '>', 0)
            ->orderBy('nombre', 'asc')
            ->get();

        $categorias = Categoria::orderBy('nombre')->get();
        $clientes = Cliente::orderBy('nombre', 'asc')->get();

        // Historial de clientes que ya registraron compras previas (para autocompletado y validación)
        $clientesHistorial = Venta::select('cliente', DB::raw('count(*) as total_compras'), DB::raw('max(fecha) as ultima_compra'))
            ->whereNotNull('cliente')
            ->where('cliente', '!=', '')
            ->groupBy('cliente')
            ->orderBy('total_compras', 'desc')
            ->get();

        $ventaRehacer = null;
        $carritoRehacer = [];

        // Rehacer venta anulada o previa: restaurar productos y precios tal cual se cobró
        if ($request->filled('rehacer_venta')) {
            $idVenta = intval($request->rehacer_venta);
            $ventaRehacer = Venta::with([
                'detalles.producto.marca', 
                'detalles.producto.unidad', 
                'detalles.producto.unidadSecundaria',
                'detalles.producto.categoria',
                'clienteRelacionado',
                'pagos',
                'ventaReemplazo'
            ])->find($idVenta);

            if ($ventaRehacer && ($ventaRehacer->estado !== 'Anulada' || ($ventaRehacer->ventaReemplazo && $ventaRehacer->ventaReemplazo->estado !== 'Anulada'))) {
                session()->flash('error', $ventaRehacer->estado !== 'Anulada'
                    ? "Solo se pueden rehacer notas anuladas (#{$ventaRehacer->numero_nota} sigue activa)."
                    : "La nota #{$ventaRehacer->numero_nota} ya fue rehecha anteriormente."
                );
                $ventaRehacer = null;
            }

            if ($ventaRehacer) {
                foreach ($ventaRehacer->detalles as $det) {
                    $p = $det->producto;
                    if (!$p) continue;

                    $unidadMedidaDet = trim($det->unidad_medida ?? '');
                    $factorDet = floatval($det->factor_conversion ?? 1);
                    $nombreSec = optional($p->unidadSecundaria)->nombre;

                    // Determinar si fue vendido en unidad secundaria
                    $esSec = ($factorDet > 1) || (!empty($nombreSec) && strcasecmp($unidadMedidaDet, $nombreSec) === 0);
                    $tipoUnidad = $esSec ? 'secundaria' : 'base';

                    $unidadBase = optional($p->unidad)->nombre ?? 'Pieza';
                    $unidadSec = $nombreSec ?? 'Paquete';
                    $factorSec = max(1, floatval($p->factor_conversion ?? 1));
                    $factorEfectivo = $esSec ? (($factorDet > 1) ? $factorDet : $factorSec) : 1;

                    $pVentaBase = floatval($p->precio_venta ?? 0);
                    $pClienteBase = ($p->precio_cliente !== null && floatval($p->precio_cliente) > 0) ? floatval($p->precio_cliente) : $pVentaBase;
                    $tienePCBase = ($p->precio_cliente !== null && floatval($p->precio_cliente) > 0);

                    $pVentaSec = floatval($p->precio_venta_secundario ?? 0);
                    $pClienteSec = ($p->precio_cliente_secundario !== null && floatval($p->precio_cliente_secundario) > 0) ? floatval($p->precio_cliente_secundario) : $pVentaSec;
                    $tienePCSec = ($p->precio_cliente_secundario !== null && floatval($p->precio_cliente_secundario) > 0);

                    $stockBase = intval($p->stock ?? 0);
                    $stockMax = $esSec ? intval(floor($stockBase / $factorEfectivo)) : $stockBase;
                    $cantVendida = floatval($det->cantidad);

                    $precioCobrado = floatval($det->precio_unitario);

                    $carritoRehacer[] = [
                        'key' => "{$p->id}_{$tipoUnidad}",
                        'id' => $p->id,
                        'codigo' => $p->codigo ?? '',
                        'nombre' => $p->nombre,
                        'tipoUnidad' => $tipoUnidad,
                        'unidadMedida' => $unidadMedidaDet ?: ($esSec ? $unidadSec : $unidadBase),
                        'factorConversion' => $factorEfectivo,
                        'tieneSecundaria' => !empty($p->id_unidad_secundaria),
                        'unidadBase' => $unidadBase,
                        'unidadSecundaria' => $unidadSec,
                        'factorSecundaria' => $factorSec,
                        'precioVentaBase' => $pVentaBase,
                        'precioClienteBase' => $pClienteBase,
                        'tienePrecioClienteBase' => $tienePCBase,
                        'precioVentaSecundario' => $pVentaSec,
                        'precioClienteSecundario' => $pClienteSec,
                        'tienePrecioClienteSec' => $tienePCSec,
                        'stockBase' => $stockBase,
                        'precioVenta' => $esSec ? $pVentaSec : $pVentaBase,
                        'precioCliente' => $esSec ? $pClienteSec : $pClienteBase,
                        'tienePrecioCliente' => $esSec ? $tienePCSec : $tienePCBase,
                        'precio' => $precioCobrado, // Precio exacto con el que se cobró
                        'esTarifaCliente' => ($ventaRehacer->tipo_tarifa === 'Regular'),
                        'cantidad' => $cantVendida,
                        'stockMaximo' => $stockMax,
                    ];
                }
            }
        }

        $arqueoActivo = ArqueoCaja::sesionActiva();
        $tipoCambio = app(\App\Services\TipoCambioService::class)->actual();
        $configFiscal = \App\Models\ConfiguracionFiscal::datos();
        $seriesComprobantes = \App\Models\SerieComprobante::where('activo', true)->get()->keyBy('tipo_documento');

        return view('pos.index', compact('productos', 'categorias', 'clientes', 'clientesHistorial', 'ventaRehacer', 'carritoRehacer', 'arqueoActivo', 'tipoCambio', 'configFiscal', 'seriesComprobantes'));
    }

    /**
     * Retorna el catálogo actualizado para refrescar la tabla del POS vía AJAX sin recargar la página.
     */
    public function productosAjax()
    {
        $productos = Producto::with(['marca', 'unidad', 'unidadSecundaria', 'categoria'])
            ->where('stock', '>', 0)
            ->orderBy('nombre', 'asc')
            ->get();

        return response()->json([
            'success'   => true,
            'total'     => $productos->count(),
            'productos' => $productos
        ]);
    }

    public function cobrar(Request $request)
    {
        if (!$request->has('productos') || empty($request->productos)) {
            return back()->with('error', 'El carrito está vacío. Agrega al menos un producto.');
        }

        $request->validate([
            'cliente'              => 'required|string|max:255',
            'metodo_pago'          => 'required|in:Efectivo,QR,Por Pagar',
            'tipo_documento'       => 'nullable|in:T,03,01',
            'productos.*.id'       => 'required|integer',
            'productos.*.cantidad' => 'required|numeric|gt:0',
            'productos.*.precio'   => 'required|numeric|gte:0',
        ], [
            'cliente.required'             => 'El nombre del cliente es obligatorio.',
            'metodo_pago.required'         => 'Debes seleccionar un método de pago.',
            'productos.*.cantidad.gt'      => 'La cantidad de cada producto debe ser mayor a 0.',
            'productos.*.precio.gte'       => 'El precio unitario no puede ser negativo.',
        ]);

        $idUsuario = Auth::id() ?? 1;
        $peruActivo = Configuracion::modalidadPeruActiva();
        $tipoDoc = $peruActivo ? strtoupper(trim($request->input('tipo_documento', 'T'))) : 'T';
        $configFiscal = ConfiguracionFiscal::datos();

        // Recalcular el total real desde los ítems del pedido (no confiar ciegamente en total_venta del DOM)
        $totalVenta = 0;
        foreach ($request->productos as $itemCheck) {
            $c = floatval($itemCheck['cantidad'] ?? 0);
            $p = floatval($itemCheck['precio'] ?? 0);
            if ($c <= 0 || $p < 0) {
                return back()->withInput()->with('error', 'Cantidad o precio unitario inválido en el carrito.');
            }
            $totalVenta += round($c * $p, 2);
        }
        $totalVenta = round($totalVenta, 2);
        if ($totalVenta <= 0) {
            return back()->withInput()->with('error', 'El importe total de la venta debe ser mayor a 0.');
        }

        if ($peruActivo) {
            // Habilitación de comprobantes según configuración fiscal
            if ($tipoDoc === 'T' && !$configFiscal->permite_notas_venta) {
                return back()->withInput()->with('error', 'La emisión de Notas de Venta Internas está deshabilitada en la configuración fiscal.');
            }
            if ($tipoDoc === '03' && !$configFiscal->permite_boletas) {
                return back()->withInput()->with('error', 'La emisión de Boletas Electrónicas está deshabilitada en la configuración fiscal.');
            }
            if ($tipoDoc === '01' && !$configFiscal->permite_facturas) {
                return back()->withInput()->with('error', 'La emisión de Facturas Electrónicas está deshabilitada en la configuración fiscal.');
            }

            // VALIDACIONES NORMATIVAS SUNAT
            if ($tipoDoc === '03' && $totalVenta > 700.00) {
                $numDoc = trim($request->input('numero_documento', ''));
                $nomCliente = trim($request->cliente);
                $sim = Configuracion::monedaSimbolo();
                if (empty($numDoc) || strlen($numDoc) < 7 || strcasecmp($nomCliente, 'Cliente Varios') === 0 || strcasecmp($nomCliente, 'Cliente Ocasional') === 0) {
                    return back()->withInput()->with('error', "Normativa SUNAT: Las Boletas de Venta que superen {$sim} 700.00 requieren obligatoriamente DNI o Carnet de Extranjería y el nombre completo del cliente.");
                }
            }

            if ($tipoDoc === '01') {
                $ruc = trim($request->input('numero_documento', ''));
                if (strlen($ruc) !== 11 || !ctype_digit($ruc)) {
                    return back()->withInput()->with('error', 'Normativa SUNAT: Las Facturas Electrónicas requieren obligatoriamente un RUC válido de 11 dígitos.');
                }
            }
        }

        // 1. Idempotencia anti-doble clic con token de envío o ventana corta para envío idéntico
        $submitToken = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $request->input('_submit_token', ''));
        $busyKey = $submitToken !== '' ? "pos_submit_busy_{$idUsuario}_{$submitToken}" : null;
        $doneKey = $submitToken !== '' ? "pos_submit_done_{$idUsuario}_{$submitToken}" : null;

        if ($doneKey && ($prevSaleId = Cache::get($doneKey))) {
            return redirect('/pos')
                ->with('success_venta_id', $prevSaleId)
                ->with('success', '¡Venta cobrada con éxito! (Confirmación procesada)');
        }
        if ($busyKey && !Cache::add($busyKey, 1, 20)) {
            return back()->withInput()->with('error', 'Cobro ya en curso. Espera un instante para evitar duplicados.');
        }

        if (!$submitToken) {
            $cantItems = count($request->productos);
            $ventaDuplicadaReciente = Venta::where('id_usuario', $idUsuario)
                ->where('cliente', trim($request->cliente))
                ->where('total', $totalVenta)
                ->where('estado', '!=', 'Anulada')
                ->where('fecha', '>=', now()->subSeconds(2))
                ->withCount('detalles')
                ->orderBy('fecha', 'desc')
                ->first();

            if ($ventaDuplicadaReciente && $ventaDuplicadaReciente->detalles_count === $cantItems) {
                return redirect('/pos')
                    ->with('success_venta_id', $ventaDuplicadaReciente->id)
                    ->with('success', '¡Venta cobrada con éxito! (Confirmación procesada)');
            }
        }

        // 2. Validación de número de nota manual (solo permitido en Notas de Venta 'T')
        $notaManual = ($tipoDoc === 'T') ? trim($request->input('numero_nota', '')) : '';
        if ($notaManual !== '') {
            $notaExistente = Venta::where(function($q) use ($notaManual) {
                    $q->where('numero_nota', $notaManual)
                      ->orWhere('numero_completo', $notaManual);
                })
                ->where('estado', '!=', 'Anulada')
                ->first();
            if ($notaExistente) {
                if ($busyKey) Cache::forget($busyKey);
                return back()->withInput()->with('error', "El número de talonario '{$notaManual}' ya está registrado en otra venta activa (#{$notaExistente->id}). Verifica el correlativo o déjalo vacío.");
            }
        }

        DB::beginTransaction();

        try {
            // 1. Obtener sesión activa de arqueo de caja con bloqueo (o abrir una automática si no existía)
            $arqueoActivo = ArqueoCaja::sesionActivaLocked();
            if (!$arqueoActivo) {
                $arqueoActivo = ArqueoCaja::create([
                    'id_usuario'     => $idUsuario,
                    'fecha_apertura' => now(),
                    'monto_inicial'  => 0.00,
                    'estado'         => 'abierto',
                    'observaciones'  => 'Sesión iniciada automáticamente desde POS',
                ]);
                $arqueoActivo = ArqueoCaja::whereKey($arqueoActivo->id)->lockForUpdate()->first();
            }

            // Bloqueo y validación de venta rehecha antes de operar pagos/stock
            $ventaOrigen = null;
            if ($request->filled('venta_origen_id')) {
                $ventaOrigen = Venta::with(['pagos'])->lockForUpdate()->find(intval($request->venta_origen_id));
                if (!$ventaOrigen) {
                    throw new \RuntimeException('La venta original que intentas rehacer no existe.');
                }
                if ($ventaOrigen->estado !== 'Anulada') {
                    throw new \RuntimeException("Solo se pueden rehacer notas previamente anuladas (la nota #{$ventaOrigen->numero_nota} sigue activa).");
                }
                if (Venta::where('venta_origen_id', $ventaOrigen->id)->where('estado', '!=', 'Anulada')->exists()) {
                    throw new \RuntimeException("La nota #{$ventaOrigen->numero_nota} ya fue rehecha en otro comprobante activo.");
                }
            }

            $metodoPago = $request->metodo_pago;
            $pagadoAnterior = $ventaOrigen ? round(floatval($ventaOrigen->monto_pagado ?? 0), 2) : 0.0;
            $montoAdelanto = 0.0;

            if ($ventaOrigen && $pagadoAnterior > 0) {
                // La venta original ya fue pagada; el nuevo total queda cubierto por el pago previo +/- ajuste
                $montoPagado    = $totalVenta;
                $saldoPendiente = 0.00;
                $metodoAdelanto = null;
                $estado         = 'Completada';
                $condicionPago  = 'CONTADO';
                if ($metodoPago === 'Por Pagar') {
                    $metodoPago = ($totalVenta > $pagadoAnterior) ? $request->input('metodo_diferencia', 'Efectivo') : ($ventaOrigen->metodo_pago ?: 'Efectivo');
                }
            } elseif ($metodoPago === 'Por Pagar') {
                $montoAdelanto = round(max(0, floatval($request->monto_adelanto ?? 0)), 2);
                if ($montoAdelanto > $totalVenta) {
                    $montoAdelanto = $totalVenta;
                }
                $montoPagado    = $montoAdelanto;
                $saldoPendiente = max(0, round($totalVenta - $montoPagado, 2));
                $metodoAdelanto = ($montoPagado > 0) ? ($request->metodo_adelanto ?? 'Efectivo') : null;
                $estado         = ($saldoPendiente > 0) ? 'Pendiente' : 'Completada';
                $condicionPago  = ($saldoPendiente > 0) ? 'CREDITO' : 'CONTADO';
            } else {
                $montoPagado    = $totalVenta;
                $saldoPendiente = 0.00;
                $metodoAdelanto = null;
                $estado         = 'Completada';
                $condicionPago  = 'CONTADO';
            }

            // GESTIÓN DE SERIE Y CORRELATIVO
            if ($notaManual !== '') {
                $numeroFinal = $notaManual;
                $serie = null;
                $correlativo = null;
                $numeroCompleto = $notaManual;
            } else {
                // Generar serie y correlativo seguro con lock concurrente
                $infoSerie = SerieComprobante::generarSiguiente($tipoDoc);
                $serie = $infoSerie['serie'];
                $correlativo = $infoSerie['correlativo'];
                $numeroCompleto = $infoSerie['numero_completo'];
                $numeroFinal = $numeroCompleto;
            }

            // Desglose tributario según régimen y aplica_igv (en Modo Solo Bolivia no aplica IGV)
            $desglose = $peruActivo
                ? $configFiscal->calcularDesglose($totalVenta)
                : [
                    'total'              => round($totalVenta, 2),
                    'descuento'          => 0.0,
                    'subtotal_gravado'   => 0.0,
                    'subtotal_exonerado' => round($totalVenta, 2),
                    'igv'                => 0.0,
                ];
            $estadoSunat = ($tipoDoc === 'T') ? 'NO_APLICA' : 'PENDIENTE';

            // Asociar o actualizar cliente registrado (sincronizando ci_nit <-> numero_documento)
            $idCliente = $request->id_cliente ? intval($request->id_cliente) : null;
            $numDocInput = trim($request->input('numero_documento', ''));
            $tipoDocIdentidad = $request->input('tipo_documento_identidad', ($tipoDoc === '01' ? '6' : ($numDocInput ? '1' : '0')));
            $dirCliInput = trim($request->input('direccion_cliente', ''));

            if (!$idCliente && !empty($request->cliente) && !in_array(strtolower(trim($request->cliente)), ['cliente varios', 'cliente ocasional'])) {
                $cliEncontrado = Cliente::where('nombre', trim($request->cliente))
                    ->when($numDocInput !== '', function($q) use ($numDocInput) {
                        $q->orWhere('numero_documento', $numDocInput)
                          ->orWhere('ci_nit', $numDocInput);
                    })
                    ->first();
                if ($cliEncontrado) {
                    $idCliente = $cliEncontrado->id;
                    $dirty = false;
                    if ($numDocInput !== '') {
                        $cliEncontrado->numero_documento = $numDocInput;
                        $cliEncontrado->tipo_documento_identidad = $tipoDocIdentidad;
                        if (empty($cliEncontrado->ci_nit)) {
                            $cliEncontrado->ci_nit = $numDocInput;
                        }
                        if ($tipoDoc === '01' && empty($cliEncontrado->razon_social)) {
                            $cliEncontrado->razon_social = trim($request->cliente);
                        }
                        $dirty = true;
                    }
                    if ($dirCliInput !== '' && empty($cliEncontrado->direccion)) {
                        $cliEncontrado->direccion = $dirCliInput;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $cliEncontrado->save();
                    }
                } elseif ($numDocInput !== '') {
                    $nuevoCli = Cliente::create([
                        'nombre'                   => trim($request->cliente),
                        'tipo_documento_identidad' => $tipoDocIdentidad,
                        'numero_documento'         => $numDocInput,
                        'ci_nit'                   => $numDocInput,
                        'razon_social'             => ($tipoDoc === '01') ? trim($request->cliente) : null,
                        'direccion'                => $dirCliInput ?: null,
                    ]);
                    $idCliente = $nuevoCli->id;
                }
            } elseif ($idCliente) {
                $cliExistente = Cliente::find($idCliente);
                if ($cliExistente) {
                    $dirty = false;
                    if ($numDocInput !== '') {
                        $cliExistente->numero_documento = $numDocInput;
                        $cliExistente->tipo_documento_identidad = $tipoDocIdentidad;
                        if (empty($cliExistente->ci_nit)) {
                            $cliExistente->ci_nit = $numDocInput;
                        }
                        if ($tipoDoc === '01' && empty($cliExistente->razon_social)) {
                            $cliExistente->razon_social = trim($request->cliente);
                        }
                        $dirty = true;
                    } elseif (!empty($cliExistente->ci_nit) && empty($cliExistente->numero_documento)) {
                        $cliExistente->numero_documento = $cliExistente->ci_nit;
                        $dirty = true;
                    }
                    if ($dirCliInput !== '' && empty($cliExistente->direccion)) {
                        $cliExistente->direccion = $dirCliInput;
                        $dirty = true;
                    }
                    if ($dirty) {
                        $cliExistente->save();
                    }
                }
            }

            // Registrar venta
            $venta = new Venta();
            $venta->venta_origen_id = $ventaOrigen ? $ventaOrigen->id : null;
            $venta->id_cliente      = $idCliente;
            $venta->cliente         = $request->cliente;
            $venta->tipo_tarifa     = $request->input('tipo_tarifa', 'Ocasional');
            $venta->metodo_pago     = $metodoPago;
            $venta->metodo_adelanto = $metodoAdelanto;
            $venta->monto_pagado    = $montoPagado;
            $venta->saldo_pendiente = $saldoPendiente;
            $venta->id_usuario      = Auth::id() ?? 1;

            // Datos Fiscales SUNAT
            $venta->tipo_documento     = $tipoDoc;
            $venta->serie              = $serie;
            $venta->correlativo        = $correlativo;
            $venta->numero_completo    = $numeroCompleto;
            $venta->condicion_pago     = $condicionPago;
            $venta->subtotal_gravado   = $desglose['subtotal_gravado'];
            $venta->subtotal_exonerado = $desglose['subtotal_exonerado'];
            $venta->subtotal_inafecto  = 0.00;
            $venta->igv                = $desglose['igv'];
            $venta->descuento          = $desglose['descuento'];
            $venta->estado_sunat       = $estadoSunat;

            // Si es venta rehecha y no cambió el total o fue crédito sin cobro previo, conservar fecha original
            if ($ventaOrigen && ($ventaOrigen->total == $totalVenta || floatval($ventaOrigen->monto_pagado ?? 0) == 0)) {
                $venta->fecha = $ventaOrigen->fecha ?: now();
            } else {
                $venta->fecha = now();
            }

            $venta->total           = $totalVenta;
            $venta->numero_nota     = $numeroFinal;
            $venta->estado          = $estado;
            $venta->save();

            // Detalle de la venta y rebaja de stock
            foreach ($request->productos as $item) {
                $idProducto = $item['id'];
                $cant = floatval($item['cantidad']);
                $factor = (!empty($item['factor_conversion']) && floatval($item['factor_conversion']) > 0)
                    ? floatval($item['factor_conversion'])
                    : 1.0;
                $unidad = !empty($item['unidad_medida']) ? trim($item['unidad_medida']) : null;
                $precio = floatval($item['precio']);

                $detalle = new DetalleVenta();
                $detalle->id_venta          = $venta->id;
                $detalle->id_producto       = $idProducto;
                $detalle->unidad_medida     = $unidad;
                $detalle->factor_conversion = $factor;
                $detalle->cantidad          = $cant;
                $detalle->precio_unitario   = $precio;
                $detalle->subtotal          = round($cant * $precio, 2);
                $detalle->save();

                // Rebajar stock con bloqueo concurrente y guardar auditoría Kardex
                $producto = Producto::lockForUpdate()->find($idProducto);
                if (!$producto) {
                    throw new \RuntimeException("El producto #{$idProducto} ya no está disponible en el catálogo.");
                }
                $stockAnterior = intval($producto->stock ?? 0);
                $unidadesFisicas = intval(ceil($cant * $factor));
                if ($unidadesFisicas <= 0) {
                    throw new \RuntimeException("Cantidad física inválida para '{$producto->nombre}'.");
                }
                if ($stockAnterior < $unidadesFisicas) {
                    throw new \RuntimeException("Stock insuficiente para '{$producto->nombre}' (Disponible: {$stockAnterior} u., Solicitado: {$unidadesFisicas} u.).");
                }
                $stockNuevo = $stockAnterior - $unidadesFisicas;

                $producto->stock = $stockNuevo;
                $producto->save();

                // Bitácora de inventario (Kardex)
                $textoUnidad = $unidad ? " ({$cant} {$unidad})" : "";
                $movimiento = new Movimiento();
                $movimiento->id_producto    = $idProducto;
                $movimiento->id_usuario     = $idUsuario;
                $movimiento->tipo           = 'Salida';
                $movimiento->cantidad       = $unidadesFisicas;
                $movimiento->stock_anterior = $stockAnterior;
                $movimiento->stock_nuevo    = $stockNuevo;
                $movimiento->motivo         = 'Venta en POS #' . $numeroFinal . $textoUnidad . ($ventaOrigen ? ' (Rehecha de #' . ($ventaOrigen->numero_nota ?? $ventaOrigen->id) . ')' : '');
                $movimiento->fecha          = now();
                $movimiento->save();
            }

            // GESTIÓN DE COBRO Y ARQUEO (REGLAS CONTABLES)
            $mensajeDiferencia = "";

            if ($ventaOrigen && floatval($ventaOrigen->monto_pagado ?? 0) > 0) {
                // La venta original YA había sido pagada en su momento
                $pagadoAnterior = floatval($ventaOrigen->monto_pagado);
                $diferencia = round($totalVenta - $pagadoAnterior, 2);

                if ($diferencia > 0) {
                    // ESCENARIO B: El total SUBIÓ (el cliente paga la diferencia hoy)
                    $metodoDif = $request->input('metodo_diferencia', $metodoPago);
                    $sim = Configuracion::monedaSimbolo();
                    PagoVenta::create([
                        'id_venta'       => $venta->id,
                        'arqueo_caja_id' => $arqueoActivo->id,
                        'id_cliente'     => $idCliente,
                        'id_usuario'     => $idUsuario,
                        'monto'          => $diferencia,
                        'metodo_pago'    => $metodoDif,
                        'referencia'     => $request->input('referencia_diferencia', null),
                        'observacion'    => "Diferencia por venta rehecha #{$ventaOrigen->numero_nota} (+{$sim} " . number_format($diferencia, 2) . ")",
                        'fecha'          => now(),
                    ]);

                    if ($metodoDif === 'QR') {
                        $arqueoActivo->increment('total_qr_sistema', $diferencia);
                    } else {
                        $arqueoActivo->increment('total_efectivo_sistema', $diferencia);
                    }

                    $mensajeDiferencia = " | Se cobró la diferencia de +{$sim} " . number_format($diferencia, 2) . " mediante " . $metodoDif;

                } elseif ($diferencia < 0) {
                    // ESCENARIO C: El total BAJÓ (hay dinero a favor del cliente)
                    $sobrante = abs($diferencia);
                    $resolucion = $request->input('resolucion_diferencia', 'saldo_favor');
                    $sim = Configuracion::monedaSimbolo();

                    if ($resolucion === 'devolucion_efectivo') {
                        if ($arqueoActivo->efectivo_esperado < $sobrante) {
                            throw new \RuntimeException("Efectivo insuficiente en Gaveta para devolver {$sim} " . number_format($sobrante, 2) . " (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                        }
                        MovimientoCaja::create([
                            'arqueo_caja_id' => $arqueoActivo->id,
                            'id_usuario'     => $idUsuario,
                            'id_venta'       => $venta->id,
                            'tipo'           => 'egreso_devolucion',
                            'metodo_pago'    => 'Efectivo',
                            'monto'          => $sobrante,
                            'motivo'         => "Devolución por corrección de Nota #{$ventaOrigen->numero_nota} (rehecha en #{$numeroFinal})",
                            'fecha'          => now(),
                        ]);

                        $arqueoActivo->increment('total_egresos', $sobrante);
                        $mensajeDiferencia = " | Se registró egreso en caja de -{$sim} " . number_format($sobrante, 2) . " por devolución física al cliente";

                    } else {
                        if (!$idCliente) {
                            throw new \RuntimeException('No se puede acreditar Saldo a Favor a un cliente ocasional sin cuenta registrada. Selecciona "Devolución en Efectivo de Caja".');
                        }
                        $cliObj = Cliente::lockForUpdate()->find($idCliente);
                        if (!$cliObj) {
                            throw new \RuntimeException('El cliente seleccionado no existe para acreditar saldo a favor.');
                        }
                        $cliObj->increment('saldo_favor', $sobrante);
                        $mensajeDiferencia = " | Se abonaron {$sim} " . number_format($sobrante, 2) . " como saldo a favor del cliente";
                    }
                }
            } else {
                // Venta normal directa o venta rehecha de una no pagada
                if ($metodoPago === 'Efectivo' || $metodoPago === 'QR') {
                    PagoVenta::create([
                        'id_venta'       => $venta->id,
                        'arqueo_caja_id' => $arqueoActivo->id,
                        'id_cliente'     => $idCliente,
                        'id_usuario'     => Auth::id() ?? 1,
                        'monto'          => $montoPagado,
                        'metodo_pago'    => $metodoPago,
                        'observacion'    => 'Cobro POS Nota #' . $numeroFinal,
                        'fecha'          => now(),
                    ]);

                    if ($metodoPago === 'QR') {
                        $arqueoActivo->increment('total_qr_sistema', $montoPagado);
                    } else {
                        $arqueoActivo->increment('total_efectivo_sistema', $montoPagado);
                    }
                } elseif ($metodoPago === 'Por Pagar' && $montoAdelanto > 0) {
                    PagoVenta::create([
                        'id_venta'       => $venta->id,
                        'arqueo_caja_id' => $arqueoActivo->id,
                        'id_cliente'     => $idCliente,
                        'id_usuario'     => Auth::id() ?? 1,
                        'monto'          => $montoAdelanto,
                        'metodo_pago'    => $metodoAdelanto,
                        'observacion'    => 'Adelanto en Nota #' . $numeroFinal,
                        'fecha'          => now(),
                    ]);

                    if ($metodoAdelanto === 'QR') {
                        $arqueoActivo->increment('total_qr_sistema', $montoAdelanto);
                    } else {
                        $arqueoActivo->increment('total_efectivo_sistema', $montoAdelanto);
                    }
                }
            }

            DB::commit();
            if ($doneKey) {
                Cache::put($doneKey, $venta->id, now()->addMinutes(10));
            }
            if ($busyKey) {
                Cache::forget($busyKey);
            }

            $sim = Configuracion::monedaSimbolo();
            $mensaje = ($metodoPago === 'Por Pagar' && $saldoPendiente > 0)
                ? "¡Venta Por Pagar registrada! Adelanto: {$sim} " . number_format($montoPagado, 2) . " | Saldo Pendiente: {$sim} " . number_format($saldoPendiente, 2) . $mensajeDiferencia
                : '¡Venta cobrada con éxito!' . $mensajeDiferencia;

            return redirect('/pos')
                ->with('success_venta_id', $venta->id)
                ->with('success_venta_doc', $venta->numero_identificador)
                ->with('success_venta_tipo', $venta->tipo_documento)
                ->with('success', $mensaje);

        } catch (\Exception $e) {
            DB::rollBack();
            if ($busyKey) {
                Cache::forget($busyKey);
            }
            return back()->withInput()->with('error', 'Error al procesar la venta: ' . $e->getMessage());
        }
    }
}
