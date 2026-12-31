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
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Models\SerieComprobante;
use App\Services\GestionPrecios;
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

        $arqueoActivo = ArqueoCaja::sesionActiva();
        $tipoCambio = app(\App\Services\TipoCambioService::class)->actual();
        $configFiscal = \App\Models\ConfiguracionFiscal::datos();
        $seriesComprobantes = \App\Models\SerieComprobante::where('activo', true)->get()->keyBy('tipo_documento');

        return view('pos.index', compact('productos', 'categorias', 'clientes', 'clientesHistorial', 'arqueoActivo', 'tipoCambio', 'configFiscal', 'seriesComprobantes'));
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
            'productos' => $productos->map(fn (Producto $producto) => [
                ...$producto->toArray(),
                'media_caja' => $producto->mediaCaja(),
            ]),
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
            'productos.*.precio'   => 'required|numeric|gte:0|max:'.GestionPrecios::MAXIMO,
            'productos.*.precio_manual' => 'nullable|in:1',
            'productos.*.motivo_precio' => 'nullable|string|max:255',
            'productos.*.tarifa_precio' => 'nullable|required_if:productos.*.precio_manual,1|in:ocasional,regular',
            'productos.*.tipo_unidad' => 'nullable|required_if:productos.*.precio_manual,1|in:base,secundaria,media_caja',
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

        // 2. Número de nota / talonario manual (solo permitido en Notas de Venta 'T'; se permite repetir el número entre distintos métodos de pago como Efectivo, QR o Por Pagar)
        $notaManual = ($tipoDoc === 'T') ? trim($request->input('numero_nota', '')) : '';

        DB::beginTransaction();

        try {
            // 1. Obtener sesión activa de Gaveta de Efectivo solo si el usuario la abrió manualmente (no abrir automática)
            $arqueoActivo = ArqueoCaja::sesionActivaLocked();

            $metodoPago = $request->metodo_pago;
            $montoAdelanto = 0.0;

            if ($metodoPago === 'Por Pagar') {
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
            $venta->fecha              = now();
            $venta->total              = $totalVenta;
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

                // Bloquear antes de comprobar la presentación y descontar el stock.
                $producto = Producto::lockForUpdate()->find($idProducto);
                if (!$producto) {
                    throw new \RuntimeException("El producto #{$idProducto} ya no está disponible en el catálogo.");
                }

                $tipoUnidad = $item['tipo_unidad'] ?? 'base';
                $mediaCaja = null;
                if ($tipoUnidad === 'media_caja') {
                    $mediaCaja = $producto->mediaCaja();
                    if (!$mediaCaja || $factor !== (float) $mediaCaja['factor']) {
                        throw new \RuntimeException("La media caja de '{$producto->nombre}' cambió. Actualiza el catálogo y revisa el carrito.");
                    }
                    if (floor($cant) !== $cant) {
                        throw new \RuntimeException("Ingresa una cantidad entera de medias cajas para '{$producto->nombre}'.");
                    }
                    if (empty($item['precio_manual']) && !in_array($precio, [$mediaCaja['venta'], $mediaCaja['cliente']], true)) {
                        throw new \RuntimeException("El precio de media caja de '{$producto->nombre}' cambió. Actualiza el catálogo y revisa el carrito.");
                    }
                    $unidad = 'Media caja';
                }

                $detalle = new DetalleVenta();
                $detalle->id_venta          = $venta->id;
                $detalle->id_producto       = $idProducto;
                $detalle->unidad_medida     = $unidad;
                $detalle->factor_conversion = $factor;
                $detalle->cantidad          = $cant;
                $detalle->precio_unitario   = $precio;
                $detalle->subtotal          = round($cant * $precio, 2);
                $detalle->save();

                if (!empty($item['precio_manual'])) {
                    $tarifa = $item['tarifa_precio'];
                    $campo = ($tarifa === 'regular' ? 'precio_cliente' : 'precio_venta').match ($tipoUnidad) {
                        'secundaria' => '_secundario',
                        'media_caja' => '_media_caja',
                        default => '',
                    };
                    $precioCatalogo = match ($tipoUnidad) {
                        'secundaria' => $producto->getPrecioSecundarioPara($tarifa),
                        'media_caja' => $mediaCaja[$tarifa === 'regular' ? 'cliente' : 'venta'],
                        default => $producto->getPrecioPara($tarifa),
                    };
                    app(GestionPrecios::class)->registrar(
                        $producto, $request->user(), 'pos_venta', $campo, $precioCatalogo, $precio, $item['motivo_precio'] ?? null, $venta->id,
                    );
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
                $movimiento->motivo         = 'Venta en POS #' . $numeroFinal . $textoUnidad;
                $movimiento->fecha          = now();
                $movimiento->save();
            }

            // GESTIÓN DE COBRO Y ARQUEO
            if ($metodoPago === 'Efectivo' || $metodoPago === 'QR') {
                $this->registrarPagoPos(
                    $venta->id,
                    $arqueoActivo,
                    $idCliente,
                    Auth::id() ?? 1,
                    $montoPagado,
                    $metodoPago,
                    'Cobro POS Nota #' . $numeroFinal
                );
            } elseif ($metodoPago === 'Por Pagar' && $montoAdelanto > 0) {
                $this->registrarPagoPos(
                    $venta->id,
                    $arqueoActivo,
                    $idCliente,
                    Auth::id() ?? 1,
                    $montoAdelanto,
                    $metodoAdelanto,
                    'Adelanto en Nota #' . $numeroFinal
                );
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
                ? "¡Venta Por Pagar registrada! Adelanto: {$sim} " . number_format($montoPagado, 2) . " | Saldo Pendiente: {$sim} " . number_format($saldoPendiente, 2)
                : '¡Venta cobrada con éxito!';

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

    /**
     * Registra un PagoVenta desde el POS y, solo si hay turno abierto manualmente en Gaveta, actualiza su acumulado.
     */
    private function registrarPagoPos(
        int $ventaId,
        ?ArqueoCaja $arqueoActivo,
        ?int $idCliente,
        int $idUsuario,
        float $monto,
        string $metodoPago,
        string $observacion,
        ?string $referencia = null
    ): void {
        PagoVenta::create([
            'id_venta'       => $ventaId,
            'arqueo_caja_id' => $arqueoActivo?->id,
            'id_cliente'     => $idCliente,
            'id_usuario'     => $idUsuario,
            'monto'          => $monto,
            'metodo_pago'    => $metodoPago,
            'referencia'     => $referencia,
            'observacion'    => $observacion,
            'fecha'          => now(),
        ]);

        if ($arqueoActivo) {
            if ($metodoPago === 'QR') {
                $arqueoActivo->increment('total_qr_sistema', $monto);
            } else {
                $arqueoActivo->increment('total_efectivo_sistema', $monto);
            }
        }
    }
}
