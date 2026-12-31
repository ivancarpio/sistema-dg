<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Venta;
use App\Models\VentaCorreccion;
use App\Models\DetalleVenta;
use App\Models\Producto;
use App\Models\Movimiento;
use App\Models\MovimientoCaja;
use App\Models\PagoVenta;
use App\Models\User;
use App\Models\Cliente;
use App\Models\CierreMes;
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Models\ArqueoCaja;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VentaController extends Controller
{
    // 1. Mostrar el historial de ventas y análisis de compradores
    public function index(Request $request)
    {
        $query = Venta::with(['usuario', 'usuarioAnulacion', 'usuarioCorreccion', 'pagos', 'ventaOrigen', 'comprobanteConsolidado', 'notasConsolidadas', 'clienteRelacionado']);

        // --- FILTROS ---
        if ($request->filled('buscar')) {
            $buscar = trim($request->buscar);
            $palabras = array_filter(explode(' ', $buscar));
            $query->where(function($q) use ($palabras) {
                foreach ($palabras as $p) {
                    $q->where(function($sub) use ($p) {
                        $sub->where('cliente', 'LIKE', "%{$p}%")
                            ->orWhere('numero_nota', 'LIKE', "%{$p}%")
                            ->orWhere('numero_completo', 'LIKE', "%{$p}%")
                            ->orWhereHas('detalles.producto', function($qp) use ($p) {
                                $qp->where('nombre', 'LIKE', "%{$p}%")
                                   ->orWhere('codigo', 'LIKE', "%{$p}%");
                            })
                            ->orWhereHas('clienteRelacionado', function($qc) use ($p) {
                                $qc->where('numero_documento', 'LIKE', "%{$p}%")
                                   ->orWhere('ci_nit', 'LIKE', "%{$p}%");
                            });
                    });
                }
            });
        }
        if ($request->filled('fecha')) {
            $query->whereDate('fecha', $request->fecha);
        }
        if ($request->filled('cajero')) {
            $query->where('id_usuario', $request->cajero);
        }

        // Filtro de Estado / Tipo amigable e intuitivo
        if ($request->filled('filtro_tipo')) {
            $ft = $request->filtro_tipo;
            if ($ft === 'completadas') {
                $query->where('estado', '!=', 'Anulada');
            } elseif ($ft === 'anuladas') {
                $query->where('estado', 'Anulada');
            } elseif ($ft === 'facturas') {
                $query->where('tipo_documento', '01');
            } elseif ($ft === 'boletas') {
                $query->where('tipo_documento', '03');
            } elseif ($ft === 'fisicas') {
                $query->whereNull('serie')
                      ->where(function ($s) {
                          $s->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                      })
                      ->where('numero_nota', 'NOT LIKE', 'SYS-%');
            } elseif ($ft === 'sistema') {
                $query->where(function ($s) {
                    $s->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                })->where(function ($s) {
                    $s->where('numero_nota', 'LIKE', 'SYS-%')->orWhereNotNull('serie');
                });
            }
        } else {
            // Compatibilidad
            if ($request->has('notas_fisicas')) {
                $query->whereNull('serie')
                      ->where(function ($s) {
                          $s->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                      })
                      ->where('numero_nota', 'NOT LIKE', 'SYS-%');
            }
            if ($request->filled('estado')) {
                $query->where('estado', $request->estado);
            }
        }

        // --- ORDENAMIENTO (SORTING) ---
        $sortBy = $request->input('sort_by', 'fecha');
        $sortOrder = $request->input('sort_order', 'desc');
        $allowedSorts = ['numero_nota', 'fecha', 'cliente', 'total'];
        
        if (in_array($sortBy, $allowedSorts)) {
            $query->orderBy($sortBy, $sortOrder)->orderBy('id', 'desc');
        } else {
            $query->orderBy('fecha', 'desc')->orderBy('id', 'desc');
        }

        $ventas = $query->get();
        $cajeros = User::orderBy('name')->get();

        // Métricas superiores para el panel (excluyendo notas T001 absorbidas en un comprobante consolidado para no duplicar ingresos)
        $totalVentasCount = Venta::count();
        $totalFacturado = Venta::where('estado', '!=', 'Anulada')->whereNull('comprobante_consolidado_id')->sum('total');
        $totalCompletadas = Venta::where('estado', '!=', 'Anulada')->whereNull('comprobante_consolidado_id')->count();
        $totalFisicas = Venta::where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->whereNull('serie')
            ->where(function ($s) {
                $s->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
            })
            ->where('numero_nota', 'NOT LIKE', 'SYS-%')
            ->count();
        $totalAnuladas = Venta::where('estado', 'Anulada')->count();

        // Compradores Recurrentes / Análisis de Clientes de Mostrador
        $compradores = Venta::where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->whereNotNull('cliente')
            ->where('cliente', '!=', '')
            ->where('cliente', '!=', 'Cliente Ocasional')
            ->select(
                'cliente',
                DB::raw('COUNT(*) as total_compras'),
                DB::raw('SUM(total) as total_gastado'),
                DB::raw('MAX(fecha) as ultima_compra'),
                DB::raw('MAX(id_cliente) as id_cliente_asociado')
            )
            ->groupBy('cliente')
            ->orderByDesc('total_compras')
            ->get();

        $clientesRegulares = Cliente::pluck('id', 'nombre')->toArray();

        $arqueoActivo = ArqueoCaja::sesionActiva();
        $mesesCerrados = CierreMes::where('estado', 'Cerrado')->pluck('mes')->all();

        $contextosCaja = [];
        foreach ($ventas as $v) {
            $contextosCaja[$v->id] = $this->analizarContextoCajaVenta($v, $arqueoActivo);
        }

        return view('ventas.index', compact(
            'ventas', 'cajeros', 'totalFacturado', 'totalCompletadas',
            'totalFisicas', 'totalAnuladas', 'totalVentasCount',
            'compradores', 'clientesRegulares',
            'arqueoActivo', 'mesesCerrados', 'contextosCaja'
        ));
    }

    // 2. Generar el PDF
    public function pdf(Request $request, $id)
    {
        $venta = Venta::with(['detalles.producto', 'usuario', 'pagos', 'clienteRelacionado'])->findOrFail($id);

        // Si es Boleta (03) o Factura (01) electrónica, mostrar SIEMPRE su formato oficial (nunca decir "Nota de Venta")
        if ($venta->es_comprobante_electronico) {
            return app(ComprobanteController::class)->imprimir($request, $id, 'a4');
        }

        $empresa = [
            'nombre'    => Configuracion::get('nombre_empresa', 'Distribuidora Guadalupe'),
            'telefono'  => Configuracion::get('telefono_empresa', ''),
            'direccion' => Configuracion::get('direccion_empresa', ''),
            'pie'       => Configuracion::get('pie_ticket', '¡Gracias por su preferencia!'),
        ];

        // Codificación base64 para que DomPDF procese el logo sin restricciones de sistema de archivos
        $logoPath = public_path('img/logo_white.png');
        if (!file_exists($logoPath)) {
            $logoPath = public_path('img/logo.png');
        }
        $logoBase64 = null;
        if (file_exists($logoPath)) {
            $logoData = file_get_contents($logoPath);
            $logoBase64 = 'data:image/png;base64,' . base64_encode($logoData);
        }

        $pdf = Pdf::loadView('ventas.pdf', compact('venta', 'empresa', 'logoBase64'));
        return $pdf->stream('Nota_Venta_' . ($venta->numero_nota ?: $venta->id) . '.pdf');
    }

    // 3. Anular venta con registro de auditoría (motivo, usuario, fecha y manejo seguro de caja pasada vs actual)
    public function anular(Request $request, $id)
    {
        if (auth()->check() && !auth()->user()->tienePermiso('anular_ventas')) {
            return back()->with('error', 'No tienes permiso para anular ventas. Contacta a un administrador.');
        }

        $request->validate([
            'motivo'                => 'required|string|min:3',
            'accion_caja_anulacion' => 'nullable|in:devolver_hoy,solo_anulacion',
            'metodo_devolucion'     => 'nullable|in:Efectivo,QR',
        ], [
            'motivo.required' => 'Debes ingresar el motivo de la anulación.',
            'motivo.min'      => 'El motivo debe tener al menos 3 caracteres.',
        ]);

        DB::beginTransaction();
        try {
            $venta = Venta::with(['detalles', 'notasConsolidadas', 'pagos'])->lockForUpdate()->findOrFail($id);

            if ($venta->estado == 'Anulada') {
                DB::rollBack();
                return back()->with('error', 'Esta venta ya fue anulada anteriormente.');
            }

            if ($msgMesCerrado = $this->obtenerMensajeBloqueoMesCerrado($venta)) {
                DB::rollBack();
                return back()->with('error', $msgMesCerrado);
            }

            if (!empty($venta->comprobante_consolidado_id)) {
                DB::rollBack();
                return back()->with('error', "Esta nota ya fue consolidada en el comprobante #{$venta->comprobante_consolidado_id}. Para anularla, debes anular primero el comprobante consolidado.");
            }

            $esConsolidado = $venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0;
            $motivoTexto   = trim($request->motivo);
            $usuarioId     = Auth::id() ?? 1;
            $sim           = Configuracion::monedaSimbolo();

            if ($esConsolidado) {
                // Si anulamos un comprobante consolidado, NO devolvemos stock físico (las notas T001 siguen siendo válidas)
                // y liberamos las notas originales para que puedan volver a facturarse/consolidarse si se desea.
                Venta::where('comprobante_consolidado_id', $venta->id)->update([
                    'comprobante_consolidado_id' => null
                ]);
            } else {
                // Devolver el 100% del stock de los ítems de esta nota (ordenando por id_producto para evitar deadlocks)
                $detallesOrdenados = $venta->detalles->sortBy('id_producto');
                foreach ($detallesOrdenados as $detalle) {
                    $producto = Producto::lockForUpdate()->find($detalle->id_producto ?? $detalle->producto_id);

                    if ($producto) {
                        $stockAnterior = intval($producto->stock ?? 0);
                        $factor = (!empty($detalle->factor_conversion) && floatval($detalle->factor_conversion) > 0)
                            ? floatval($detalle->factor_conversion)
                            : 1.0;
                        $cantidadDevuelta = intval(ceil(floatval($detalle->cantidad) * $factor));
                        $stockNuevo = $stockAnterior + $cantidadDevuelta;

                        $producto->stock = $stockNuevo;
                        $producto->save();

                        $textoUnidad = !empty($detalle->unidad_medida) ? " ({$detalle->cantidad} {$detalle->unidad_medida})" : "";
                        $movimiento = new Movimiento();
                        $movimiento->id_producto    = $producto->id;
                        $movimiento->tipo           = 'Devolución';
                        $movimiento->cantidad       = $cantidadDevuelta;
                        $movimiento->stock_anterior = $stockAnterior;
                        $movimiento->stock_nuevo    = $stockNuevo;
                        $movimiento->motivo         = 'Devolución por Anulación #' . $venta->numero_identificador . $textoUnidad . ' (Motivo: ' . $motivoTexto . ')';
                        $movimiento->id_usuario     = $usuarioId;
                        $movimiento->fecha          = now();
                        $movimiento->save();
                    }
                }

                // Gestión de dinero en Gaveta según turno abierto actual vs día anterior / arqueo cerrado
                $arqueoActivo = ArqueoCaja::sesionActivaLocked();
                $ctx = $this->analizarContextoCajaVenta($venta, $arqueoActivo);

                if ($ctx['pagado_anterior'] > 0) {
                    if ($ctx['es_turno_abierto'] && $arqueoActivo) {
                        // Mismo turno abierto: revertir automáticamente montos cobrados en este turno
                        $pagosEnTurno = $venta->pagos->where('arqueo_caja_id', $arqueoActivo->id);
                        $montoEfectivoTurno = round((float) $pagosEnTurno->where('metodo_pago', '!=', 'QR')->sum('monto'), 2);
                        $montoQrTurno       = round((float) $pagosEnTurno->where('metodo_pago', 'QR')->sum('monto'), 2);

                        if ($montoEfectivoTurno > 0) {
                            if ($arqueoActivo->efectivo_esperado < $montoEfectivoTurno) {
                                throw new \RuntimeException("Efectivo insuficiente en Gaveta para devolver {$sim} " . number_format($montoEfectivoTurno, 2) . " por anulación (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                            }
                            MovimientoCaja::create([
                                'arqueo_caja_id' => $arqueoActivo->id,
                                'id_usuario'     => $usuarioId,
                                'id_venta'       => $venta->id,
                                'tipo'           => 'egreso_devolucion',
                                'metodo_pago'    => 'Efectivo',
                                'monto'          => $montoEfectivoTurno,
                                'motivo'         => 'Devolución por anulación #' . $venta->numero_identificador . ' (' . $motivoTexto . ')',
                                'fecha'          => now(),
                            ]);
                            $arqueoActivo->increment('total_egresos', $montoEfectivoTurno);
                        }

                        if ($montoQrTurno > 0) {
                            MovimientoCaja::create([
                                'arqueo_caja_id' => $arqueoActivo->id,
                                'id_usuario'     => $usuarioId,
                                'id_venta'       => $venta->id,
                                'tipo'           => 'egreso_devolucion',
                                'metodo_pago'    => 'QR',
                                'monto'          => $montoQrTurno,
                                'motivo'         => 'Reversión QR por anulación #' . $venta->numero_identificador . ' (' . $motivoTexto . ')',
                                'fecha'          => now(),
                            ]);
                            $descuentoQr = min((float) $arqueoActivo->total_qr_sistema, $montoQrTurno);
                            if ($descuentoQr > 0) {
                                $arqueoActivo->decrement('total_qr_sistema', $descuentoQr);
                            }
                        }
                    } elseif ($ctx['es_dia_anterior_o_cerrado']) {
                        // Día anterior o turno cerrado: NUNCA tocar arqueo pasado; preguntar qué pasó hoy
                        $accionCaja = $request->input('accion_caja_anulacion');
                        if (!in_array($accionCaja, ['devolver_hoy', 'solo_anulacion'], true)) {
                            throw new \RuntimeException('Esta venta fue cobrada en un día o turno anterior. Selecciona si hoy salió devolución de caja o si fue un registro duplicado/error sin movimiento de caja.');
                        }

                        if ($accionCaja === 'devolver_hoy') {
                            if (!$arqueoActivo) {
                                throw new \RuntimeException('Para registrar la devolución de dinero hoy necesitas tener un turno abierto en Gaveta de Efectivo (o elige la opción de registro duplicado sin movimiento de caja).');
                            }
                            $metodoDev = $request->input('metodo_devolucion') ?: $ctx['metodo_sugerido'];
                            $montoDev  = $ctx['pagado_anterior'];

                            if ($metodoDev === 'Efectivo') {
                                if ($arqueoActivo->efectivo_esperado < $montoDev) {
                                    throw new \RuntimeException("Efectivo insuficiente en Gaveta de hoy para devolver {$sim} " . number_format($montoDev, 2) . " (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                                }
                                MovimientoCaja::create([
                                    'arqueo_caja_id' => $arqueoActivo->id,
                                    'id_usuario'     => $usuarioId,
                                    'id_venta'       => $venta->id,
                                    'tipo'           => 'egreso_devolucion',
                                    'metodo_pago'    => 'Efectivo',
                                    'monto'          => $montoDev,
                                    'motivo'         => "Devolución física hoy por anulación Nota #{$venta->numero_identificador} (Motivo: {$motivoTexto})",
                                    'fecha'          => now(),
                                ]);
                                $arqueoActivo->increment('total_egresos', $montoDev);
                            } else {
                                MovimientoCaja::create([
                                    'arqueo_caja_id' => $arqueoActivo->id,
                                    'id_usuario'     => $usuarioId,
                                    'id_venta'       => $venta->id,
                                    'tipo'           => 'egreso_devolucion',
                                    'metodo_pago'    => 'QR',
                                    'monto'          => $montoDev,
                                    'motivo'         => "Devolución QR hoy por anulación Nota #{$venta->numero_identificador} (Motivo: {$motivoTexto})",
                                    'fecha'          => now(),
                                ]);
                                $descuentoQr = min((float) $arqueoActivo->total_qr_sistema, $montoDev);
                                if ($descuentoQr > 0) {
                                    $arqueoActivo->decrement('total_qr_sistema', $descuentoQr);
                                }
                            }
                        }
                        // Si elige 'solo_anulacion': no afecta el turno cerrado pasado ni la caja de hoy
                    }
                }
            }

            // Marcar la venta como anulada con trazabilidad completa
            $venta->estado = 'Anulada';
            if ($venta->es_comprobante_electronico) {
                $venta->estado_sunat = 'ANULADO';
            }
            $venta->motivo_anulacion     = $motivoTexto;
            $venta->id_usuario_anulacion = $usuarioId;
            $venta->fecha_anulacion      = now();
            $venta->save();

            DB::commit();
            $msg = $esConsolidado
                ? 'Comprobante consolidado anulado correctamente. Las notas de venta originales fueron liberadas sin alterar el inventario físico.'
                : 'Venta anulada correctamente. Stock devuelto al inventario y bitácora de anulación registrada.';
            return back()->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Error crítico al anular: ' . $e->getMessage());
        }
    }

    // 4. Registrar abono o cobro de saldo pendiente para una nota
    public function registrarAbono(Request $request, $id)
    {
        $sim = Configuracion::monedaSimbolo();
        $request->validate([
            'monto_abono' => 'required|numeric|min:0.5',
            'metodo_pago' => 'required|in:Efectivo,QR',
            'observacion' => 'nullable|string|max:255',
        ], [
            'monto_abono.required' => 'Debes ingresar el monto a cobrar.',
            'monto_abono.numeric'  => 'El monto debe ser un valor numérico válido.',
            'monto_abono.min'      => 'El monto mínimo a cobrar es ' . $sim . ' 0.50.',
            'metodo_pago.required' => 'Debes seleccionar el método de pago del cobro.',
        ]);

        DB::beginTransaction();
        try {
            $venta = Venta::lockForUpdate()->findOrFail($id);

            if ($venta->estado === 'Anulada') {
                DB::rollBack();
                return back()->with('error', 'No se puede registrar pagos en una venta anulada.');
            }

            if (!empty($venta->comprobante_consolidado_id)) {
                DB::rollBack();
                return back()->with('error', 'Esta nota ya fue consolidada en un comprobante oficial. Registra el cobro en el comprobante consolidado.');
            }

            $saldoActual = floatval($venta->saldo_pendiente ?? 0);
            if ($saldoActual <= 0) {
                DB::rollBack();
                return back()->with('error', 'Esta venta ya se encuentra liquidada al 100%. Saldo pendiente: ' . $sim . ' 0.00.');
            }

            $abono = round(min($saldoActual, floatval($request->monto_abono)), 2);

            $nuevoSaldo = max(0, round($saldoActual - $abono, 2));
            $nuevoPagado = round(floatval($venta->monto_pagado ?? 0) + $abono, 2);

            $venta->monto_pagado = $nuevoPagado;
            $venta->saldo_pendiente = $nuevoSaldo;
            if ($nuevoSaldo == 0) {
                $venta->estado = 'Completada';
            }
            $venta->save();

            $arqueoActivo = ArqueoCaja::sesionActivaLocked();
            \App\Models\PagoVenta::create([
                'id_venta'       => $venta->id,
                'arqueo_caja_id' => $arqueoActivo?->id,
                'id_cliente'     => $venta->id_cliente,
                'id_usuario'     => auth()->id() ?? 1,
                'monto'          => $abono,
                'metodo_pago'    => $request->metodo_pago,
                'observacion'    => $request->observacion ? trim($request->observacion) : 'Cobro de saldo pendiente',
                'fecha'          => now(),
            ]);

            if ($arqueoActivo) {
                if ($request->metodo_pago === 'QR') {
                    $arqueoActivo->increment('total_qr_sistema', $abono);
                } else {
                    $arqueoActivo->increment('total_efectivo_sistema', $abono);
                }
            }

            DB::commit();

            $mensaje = "¡Cobro registrado exitosamente! Se cobraron {$sim} " . number_format($abono, 2) . " mediante " . $request->metodo_pago . ".";
            if ($nuevoSaldo == 0) {
                $mensaje .= " La nota " . ($venta->numero_nota ?? ('SYS-'.$venta->id)) . " quedó 100% LIQUIDADA.";
            } else {
                $mensaje .= " Saldo restante: {$sim} " . number_format($nuevoSaldo, 2) . ".";
            }

            return back()->with('success', $mensaje);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al registrar el cobro: ' . $e->getMessage());
        }
    }

    // 5. Mostrar detalle completo del comprobante y estado fiscal SUNAT
    public function show($id)
    {
        $venta = Venta::with([
            'detalles.producto',
            'usuario',
            'usuarioAnulacion',
            'usuarioCorreccion',
            'correcciones.usuario',
            'correcciones.arqueoAjustado',
            'pagos.usuario',
            'clienteRelacionado',
            'notasConsolidadas.detalles.producto',
            'comprobanteConsolidado'
        ])->findOrFail($id);

        $configFiscal = ConfiguracionFiscal::datos();
        $monedaSimbolo = Configuracion::monedaSimbolo();
        $arqueoActivo = ArqueoCaja::sesionActiva();
        $contextoCaja = $this->analizarContextoCajaVenta($venta, $arqueoActivo);
        $msgMesCerrado = $this->obtenerMensajeBloqueoMesCerrado($venta);

        return view('ventas.show', compact(
            'venta',
            'configFiscal',
            'monedaSimbolo',
            'arqueoActivo',
            'contextoCaja',
            'msgMesCerrado'
        ));
    }

    // 6. Formulario dedicado para CORREGIR una venta activa (devolución parcial / errores puntuales)
    public function corregir($id)
    {
        if (auth()->check() && !auth()->user()->tienePermiso('anular_ventas')) {
            return redirect()->route('ventas.index')->with('error', 'No tienes permiso para corregir ventas.');
        }

        $venta = Venta::with([
            'detalles.producto.marca',
            'detalles.producto.unidad',
            'detalles.producto.unidadSecundaria',
            'pagos',
            'notasConsolidadas',
            'clienteRelacionado',
            'usuario',
            'correcciones.usuario',
        ])->findOrFail($id);

        if ($msgErr = $this->validarVentaCorregible($venta)) {
            return redirect()->route('ventas.show', $venta->id)->with('error', $msgErr);
        }

        $clientes = Cliente::orderBy('nombre', 'asc')->get();
        $arqueoActivo = ArqueoCaja::sesionActiva();
        $contextoCaja = $this->analizarContextoCajaVenta($venta, $arqueoActivo);
        $monedaSimbolo = Configuracion::monedaSimbolo();

        // Calcular unidades físicas ya consumidas por esta venta por producto para validar stock real disponible en UI
        $unidadesOriginalesPorProd = [];
        $stockBaseMap = [];
        $itemsIniciales = [];
        foreach ($venta->detalles as $det) {
            $p = $det->producto;
            if (!$p) continue;

            $factorDet = (!empty($det->factor_conversion) && floatval($det->factor_conversion) > 0)
                ? floatval($det->factor_conversion)
                : 1.0;
            $uFis = intval(ceil(floatval($det->cantidad) * $factorDet));
            $unidadesOriginalesPorProd[$p->id] = ($unidadesOriginalesPorProd[$p->id] ?? 0) + $uFis;
            $stockBaseMap[$p->id] = intval($p->stock ?? 0);

            $unidadMedidaDet = trim($det->unidad_medida ?? '');
            $nombreSec = optional($p->unidadSecundaria)->nombre;
            $esSec = ($factorDet > 1) || (!empty($nombreSec) && strcasecmp($unidadMedidaDet, $nombreSec) === 0);

            $unidadBase = optional($p->unidad)->nombre ?? 'Pieza';
            $unidadSec = $nombreSec ?? 'Paquete';
            $factorSec = max(1, floatval($p->factor_conversion ?? 1));
            $esMediaCaja = strcasecmp($unidadMedidaDet, 'Media caja') === 0;
            $mediaCaja = $p->mediaCaja();
            if ($esMediaCaja) {
                $mediaCaja = [
                    'factor' => $factorDet,
                    'venta' => $mediaCaja['venta'] ?? (float) $det->precio_unitario,
                    'cliente' => $mediaCaja['cliente'] ?? (float) $det->precio_unitario,
                ];
            }

            $itemsIniciales[] = [
                'id'                        => $p->id,
                'codigo'                    => $p->codigo ?? '',
                'nombre'                    => $p->nombre,
                'marca'                     => optional($p->marca)->nombre ?? '',
                'tipoUnidad'                => $esMediaCaja ? 'media_caja' : ($esSec ? 'secundaria' : 'base'),
                'unidadMedida'              => $unidadMedidaDet ?: ($esSec ? $unidadSec : $unidadBase),
                'factorConversion'          => $esMediaCaja ? $factorDet : ($esSec ? (($factorDet > 1) ? $factorDet : $factorSec) : 1),
                'tieneSecundaria'           => !empty($p->id_unidad_secundaria),
                'unidadBase'                => $unidadBase,
                'unidadSecundaria'          => $unidadSec,
                'factorSecundaria'          => $factorSec,
                'mediaCaja'                 => $mediaCaja,
                'precioVentaBase'           => floatval($p->precio_venta ?? 0),
                'precioClienteBase'         => ($p->precio_cliente !== null && floatval($p->precio_cliente) > 0) ? floatval($p->precio_cliente) : floatval($p->precio_venta ?? 0),
                'precioVentaSecundario'     => floatval($p->precio_venta_secundario ?? 0),
                'precioClienteSecundario'   => ($p->precio_cliente_secundario !== null && floatval($p->precio_cliente_secundario) > 0) ? floatval($p->precio_cliente_secundario) : floatval($p->precio_venta_secundario ?? 0),
                'precio'                    => floatval($det->precio_unitario),
                'cantidad'                  => floatval($det->cantidad),
            ];
        }

        return view('ventas.corregir', compact(
            'venta',
            'clientes',
            'arqueoActivo',
            'contextoCaja',
            'monedaSimbolo',
            'itemsIniciales',
            'unidadesOriginalesPorProd',
            'stockBaseMap'
        ));
    }

    // Búsqueda bajo demanda para el catálogo del formulario de corrección.
    public function buscarProductosCorreccion(Request $request, $id)
    {
        if (auth()->check() && !auth()->user()->tienePermiso('anular_ventas')) {
            return response()->json(['message' => 'No tienes permiso para corregir ventas.'], 403);
        }

        $venta = Venta::with('detalles.producto')->findOrFail($id);
        if ($msgErr = $this->validarVentaCorregible($venta)) {
            return response()->json(['message' => $msgErr], 422);
        }

        $termino = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $termino = preg_replace('/[^\p{L}\p{N}\s\-]+/u', ' ', $termino);
        $palabras = preg_split('/\s+/u', $termino, -1, PREG_SPLIT_NO_EMPTY);
        if (mb_strlen($termino) < 2 || empty($palabras)) {
            return response()->json(['productos' => []]);
        }

        $unidadesOriginales = [];
        foreach ($venta->detalles as $detalle) {
            $producto = $detalle->producto;
            if (!$producto) continue;
            $factor = (!empty($detalle->factor_conversion) && floatval($detalle->factor_conversion) > 0)
                ? floatval($detalle->factor_conversion)
                : 1;
            $unidadesOriginales[$producto->id] = ($unidadesOriginales[$producto->id] ?? 0)
                + intval(ceil(floatval($detalle->cantidad) * $factor));
        }

        $query = Producto::with(['marca', 'unidad', 'unidadSecundaria']);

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

        $productos = $query->orderBy('nombre')->get()->map(function ($producto) use ($unidadesOriginales) {
            $precioVentaBase = floatval($producto->precio_venta ?? 0);
            $precioClienteBase = ($producto->precio_cliente !== null && floatval($producto->precio_cliente) > 0)
                ? floatval($producto->precio_cliente)
                : $precioVentaBase;
            $precioVentaSecundario = floatval($producto->precio_venta_secundario ?? 0);
            $precioClienteSecundario = ($producto->precio_cliente_secundario !== null && floatval($producto->precio_cliente_secundario) > 0)
                ? floatval($producto->precio_cliente_secundario)
                : $precioVentaSecundario;
            $stock = intval($producto->stock ?? 0);
            $unidadesOriginalesProducto = intval($unidadesOriginales[$producto->id] ?? 0);

            return [
                'id' => $producto->id,
                'codigo' => $producto->codigo ?? '',
                'nombre' => $producto->nombre,
                'marca' => optional($producto->marca)->nombre ?? '—',
                'stock' => $stock,
                'stock_max' => $stock + $unidadesOriginalesProducto,
                'unidades_originales' => $unidadesOriginalesProducto,
                'tiene_secundaria' => !empty($producto->id_unidad_secundaria),
                'unidad_base' => optional($producto->unidad)->nombre ?? 'Pieza',
                'unidad_secundaria' => optional($producto->unidadSecundaria)->nombre ?? 'Paquete',
                'factor_secundaria' => max(1, floatval($producto->factor_conversion ?? 1)),
                'precio_venta_base' => $precioVentaBase,
                'precio_cliente_base' => $precioClienteBase,
                'precio_venta_secundario' => $precioVentaSecundario,
                'precio_cliente_secundario' => $precioClienteSecundario,
                'media_caja' => $producto->mediaCaja(),
            ];
        });

        return response()->json(['productos' => $productos]);
    }

    // 7. Guardar Corrección in-place con inventario diferencial estricto, fecha intacta y caja sin doble conteo
    public function guardarCorreccion(Request $request, $id)
    {
        if (auth()->check() && !auth()->user()->tienePermiso('anular_ventas')) {
            return back()->with('error', 'No tienes permiso para corregir ventas.');
        }

        $request->validate([
            'motivo_correccion'    => 'required|string|min:3|max:500',
            'cliente'              => 'required|string|max:255',
            'metodo_pago'          => 'required|in:Efectivo,QR,Por Pagar',
            'tipo_tarifa'          => 'nullable|in:Ocasional,Regular',
            'numero_nota'          => 'nullable|string|max:100',
            'resolucion_caja_pasada' => 'nullable|in:ajuste_caja_hoy,solo_digitacion',
            'metodo_diferencia'    => 'nullable|in:Efectivo,QR',
            'productos'            => 'required|array|min:1',
            'productos.*.id'       => 'required|integer',
            'productos.*.cantidad' => 'required|numeric|gt:0',
            'productos.*.precio'   => 'required|numeric|gte:0',
            'productos.*.tipo_unidad' => 'nullable|in:base,secundaria,media_caja',
        ], [
            'motivo_correccion.required' => 'Debes ingresar el motivo de la corrección.',
            'motivo_correccion.min'      => 'El motivo debe tener al menos 3 caracteres.',
            'cliente.required'           => 'El nombre del cliente es obligatorio.',
            'productos.required'         => 'La venta debe conservar al menos un producto (si se canceló al 100%, usa Anular).',
            'productos.*.cantidad.gt'    => 'La cantidad de cada ítem debe ser mayor a 0.',
            'productos.*.precio.gte'     => 'El precio unitario no puede ser negativo.',
        ]);

        DB::beginTransaction();
        try {
            $venta = Venta::with(['detalles', 'notasConsolidadas', 'pagos'])->lockForUpdate()->findOrFail($id);

            if ($msgErr = $this->validarVentaCorregible($venta)) {
                throw new \RuntimeException($msgErr);
            }

            $usuarioId   = Auth::id() ?? 1;
            $motivoTexto = trim($request->motivo_correccion);
            $sim         = Configuracion::monedaSimbolo();

            // 1. Normalizar ítems nuevos y recalcular total real desde servidor
            $itemsNuevos = [];
            $totalNuevo  = 0.0;
            foreach ($request->productos as $itemRaw) {
                $pid    = intval($itemRaw['id']);
                $cant   = floatval($itemRaw['cantidad']);
                $factor = (!empty($itemRaw['factor_conversion']) && floatval($itemRaw['factor_conversion']) > 0)
                    ? floatval($itemRaw['factor_conversion'])
                    : 1.0;
                $precio = round(floatval($itemRaw['precio']), 2);
                $unidad = !empty($itemRaw['unidad_medida']) ? trim($itemRaw['unidad_medida']) : null;
                $esMediaCaja = ($itemRaw['tipo_unidad'] ?? null) === 'media_caja';
                $uFis   = intval(ceil($cant * $factor));

                if ($uFis <= 0 || $precio < 0) {
                    throw new \RuntimeException('Se detectaron cantidades o precios inválidos en los productos.');
                }

                $sub = round($cant * $precio, 2);
                $totalNuevo += $sub;

                $itemsNuevos[] = [
                    'id_producto'       => $pid,
                    'unidad_medida'     => $esMediaCaja ? 'Media caja' : $unidad,
                    'es_media_caja'     => $esMediaCaja,
                    'factor_conversion' => $factor,
                    'cantidad'          => $cant,
                    'precio_unitario'   => $precio,
                    'subtotal'          => $sub,
                    'unidades_fisicas'  => $uFis,
                ];
            }

            $totalNuevo = round($totalNuevo, 2);
            if ($totalNuevo <= 0) {
                throw new \RuntimeException('El total corregido debe ser mayor a 0 (si toda la compra fue anulada, usa Anular).');
            }

            // 2. Inventario ESTRICTAMENTE POR DIFERENCIA NETA por producto (en unidades físicas reales)
            $unidadesAntes = [];
            foreach ($venta->detalles as $detOld) {
                $pid = intval($detOld->id_producto);
                $factorOld = (!empty($detOld->factor_conversion) && floatval($detOld->factor_conversion) > 0)
                    ? floatval($detOld->factor_conversion)
                    : 1.0;
                $uOld = intval(ceil(floatval($detOld->cantidad) * $factorOld));
                $unidadesAntes[$pid] = ($unidadesAntes[$pid] ?? 0) + $uOld;
            }

            $unidadesDespues = [];
            foreach ($itemsNuevos as $it) {
                $pid = $it['id_producto'];
                $unidadesDespues[$pid] = ($unidadesDespues[$pid] ?? 0) + $it['unidades_fisicas'];
            }

            $todosProdIds = array_values(array_unique(array_merge(array_keys($unidadesAntes), array_keys($unidadesDespues))));
            sort($todosProdIds);

            $productosLock = Producto::whereIn('id', $todosProdIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($itemsNuevos as $item) {
                if (!$item['es_media_caja']) {
                    continue;
                }
                $producto = $productosLock->get($item['id_producto']);
                $mediaCaja = $producto?->mediaCaja();
                $factor = $item['factor_conversion'];
                $conservaPresentacion = $venta->detalles->contains(fn ($detalle) =>
                    (int) $detalle->id_producto === $item['id_producto']
                    && strcasecmp(trim($detalle->unidad_medida ?? ''), 'Media caja') === 0
                    && (float) $detalle->factor_conversion === $factor
                );
                if (floor($item['cantidad']) !== $item['cantidad']
                    || (!$conservaPresentacion && (!$mediaCaja || (float) $mediaCaja['factor'] !== $factor))) {
                    throw new \RuntimeException('Revisa la cantidad y el contenido de media caja en la corrección.');
                }
            }

            $numeroIdentPrev = $venta->numero_identificador;
            $itemsAudit = [];

            foreach ($todosProdIds as $pid) {
                $antes   = $unidadesAntes[$pid] ?? 0;
                $despues = $unidadesDespues[$pid] ?? 0;
                $diffU   = $despues - $antes;

                $prod = $productosLock[$pid] ?? null;
                if (!$prod && $despues > 0) {
                    throw new \RuntimeException("El producto #{$pid} ya no existe en el catálogo.");
                }

                // Si no cambió la cantidad física, NO se toca el stock NI se genera movimiento en Kardex
                if ($diffU === 0 || !$prod) {
                    continue;
                }

                $stockAnterior = intval($prod->stock ?? 0);

                if ($diffU > 0) {
                    if ($stockAnterior < $diffU) {
                        throw new \RuntimeException("Stock insuficiente para '{$prod->nombre}' al ampliar venta (Disponible: {$stockAnterior} u., Requerido adicional: {$diffU} u.).");
                    }
                    $stockNuevo = $stockAnterior - $diffU;
                    $prod->stock = $stockNuevo;
                    $prod->save();

                    $mov = new Movimiento();
                    $mov->id_producto    = $pid;
                    $mov->id_usuario     = $usuarioId;
                    $mov->tipo           = 'Salida';
                    $mov->cantidad       = $diffU;
                    $mov->stock_anterior = $stockAnterior;
                    $mov->stock_nuevo    = $stockNuevo;
                    $mov->motivo         = "Corrección Nota #{$numeroIdentPrev} (+{$diffU} u. adicionales · Motivo: {$motivoTexto})";
                    $mov->fecha          = now();
                    $mov->save();

                    $itemsAudit[] = [
                        'codigo'  => $prod->codigo,
                        'nombre'  => $prod->nombre,
                        'antes'   => $antes,
                        'despues' => $despues,
                        'diff'    => $diffU,
                        'accion'  => $antes === 0 ? 'agregado' : 'aumentado',
                    ];
                } else {
                    $devolver = abs($diffU);
                    $stockNuevo = $stockAnterior + $devolver;
                    $prod->stock = $stockNuevo;
                    $prod->save();

                    $mov = new Movimiento();
                    $mov->id_producto    = $pid;
                    $mov->id_usuario     = $usuarioId;
                    $mov->tipo           = 'Devolución';
                    $mov->cantidad       = $devolver;
                    $mov->stock_anterior = $stockAnterior;
                    $mov->stock_nuevo    = $stockNuevo;
                    $mov->motivo         = "Devolución parcial por Corrección Nota #{$numeroIdentPrev} (-{$devolver} u. · Motivo: {$motivoTexto})";
                    $mov->fecha          = now();
                    $mov->save();

                    $itemsAudit[] = [
                        'codigo'  => $prod->codigo,
                        'nombre'  => $prod->nombre,
                        'antes'   => $antes,
                        'despues' => $despues,
                        'diff'    => $diffU,
                        'accion'  => $despues === 0 ? 'quitado' : 'reducido',
                    ];
                }
            }

            // 3. Reemplazar detalle_ventas de forma limpia con los ítems corregidos
            DetalleVenta::where('id_venta', $venta->id)->delete();
            foreach ($itemsNuevos as $it) {
                $det = new DetalleVenta();
                $det->id_venta          = $venta->id;
                $det->id_producto       = $it['id_producto'];
                $det->unidad_medida     = $it['unidad_medida'];
                $det->factor_conversion = $it['factor_conversion'];
                $det->cantidad          = $it['cantidad'];
                $det->precio_unitario   = $it['precio_unitario'];
                $det->subtotal          = $it['subtotal'];
                $det->save();
            }

            // 4. Actualizar cliente, nota y metadatos generales SIN TOCAR $venta->fecha original
            $datosAudit = [];
            $nuevoClienteNombre = trim($request->cliente);
            $nuevoIdCliente = $request->filled('id_cliente') ? intval($request->id_cliente) : null;
            if (!$nuevoIdCliente && !in_array(strtolower($nuevoClienteNombre), ['cliente varios', 'cliente ocasional'])) {
                $cliMatch = Cliente::where('nombre', $nuevoClienteNombre)->first();
                if ($cliMatch) {
                    $nuevoIdCliente = $cliMatch->id;
                }
            }
            if ($nuevoClienteNombre !== $venta->cliente) {
                $datosAudit[] = "Cliente: '{$venta->cliente}' → '{$nuevoClienteNombre}'";
            }

            $notaInput = trim($request->input('numero_nota', ''));
            if ($venta->tipo_documento === 'T' && $notaInput !== '' && $notaInput !== $venta->numero_nota) {
                $datosAudit[] = "Nº Nota: '{$venta->numero_nota}' → '{$notaInput}'";
                $venta->numero_nota     = $notaInput;
                $venta->numero_completo = empty($venta->serie) ? $notaInput : $venta->numero_completo;
            }
            $numeroIdentNuevo = $venta->numero_identificador;

            $nuevoMetodoPago = $request->metodo_pago;
            if ($nuevoMetodoPago !== $venta->metodo_pago) {
                $datosAudit[] = "Método: '{$venta->metodo_pago}' → '{$nuevoMetodoPago}'";
            }

            $totalAnterior   = round(floatval($venta->total ?? 0), 2);
            $pagadoAnterior  = round(floatval($venta->monto_pagado ?? 0), 2);
            $metodoAnterior  = $venta->metodo_pago ?: 'Efectivo';

            // 5. Calcular nuevo estado financiero y conexión con Gaveta de Efectivo sin doble conteo
            $arqueoActivo = ArqueoCaja::sesionActivaLocked();
            $ctx = $this->analizarContextoCajaVenta($venta, $arqueoActivo);
            $resolucionCaja = 'sin_diferencia';
            $arqueoAjustadoId = null;

            // Determinar nuevo monto_pagado y saldo_pendiente
            if ($nuevoMetodoPago === 'Por Pagar') {
                if ($metodoAnterior !== 'Por Pagar') {
                    // Cambió de venta Contado (Efectivo/QR) a Por Pagar (crédito): la deuda pasa a ser el total nuevo
                    $nuevoPagado = 0.00;
                    $nuevoSaldo  = $totalNuevo;
                } else {
                    // Ya era Por Pagar: conservar adelantos/abonos previos si alcanzan; si bajó debajo de lo pagado, la diferencia queda por devolver
                    if ($totalNuevo >= $pagadoAnterior) {
                        $nuevoPagado = $pagadoAnterior;
                        $nuevoSaldo  = round($totalNuevo - $nuevoPagado, 2);
                    } else {
                        $nuevoPagado = $totalNuevo;
                        $nuevoSaldo  = 0.00;
                    }
                }
                $nuevoEstado    = ($nuevoSaldo > 0) ? 'Pendiente' : 'Completada';
                $nuevaCondicion = ($nuevoSaldo > 0) ? 'CREDITO' : 'CONTADO';
            } else {
                $nuevoPagado    = $totalNuevo;
                $nuevoSaldo     = 0.00;
                $nuevoEstado    = 'Completada';
                $nuevaCondicion = 'CONTADO';
            }

            $diferenciaDinero = round($nuevoPagado - $pagadoAnterior, 2);
            $cambioMetodoMismoTurno = ($diferenciaDinero == 0.0 && $pagadoAnterior > 0 && $nuevoMetodoPago !== 'Por Pagar' && $metodoAnterior !== 'Por Pagar' && $nuevoMetodoPago !== $metodoAnterior);

            if ($diferenciaDinero == 0.0 && !$cambioMetodoMismoTurno) {
                $resolucionCaja = ($nuevoMetodoPago === 'Por Pagar') ? 'credito' : 'sin_diferencia';
            } elseif ($cambioMetodoMismoTurno) {
                // Solo cambió Efectivo <-> QR por exactamente el mismo monto
                if ($ctx['es_turno_abierto'] && $arqueoActivo) {
                    $montoMismoTurno = round((float) $venta->pagos->where('arqueo_caja_id', $arqueoActivo->id)->sum('monto'), 2);
                    if ($montoMismoTurno > 0) {
                        if ($metodoAnterior === 'Efectivo' && $nuevoMetodoPago === 'QR') {
                            if ($arqueoActivo->efectivo_esperado < $montoMismoTurno) {
                                throw new \RuntimeException("Efectivo insuficiente en Gaveta para reclasificar {$sim} " . number_format($montoMismoTurno, 2) . " a QR.");
                            }
                            $arqueoActivo->decrement('total_efectivo_sistema', min((float) $arqueoActivo->total_efectivo_sistema, $montoMismoTurno));
                            $arqueoActivo->increment('total_qr_sistema', $montoMismoTurno);
                        } elseif ($metodoAnterior === 'QR' && $nuevoMetodoPago === 'Efectivo') {
                            $arqueoActivo->decrement('total_qr_sistema', min((float) $arqueoActivo->total_qr_sistema, $montoMismoTurno));
                            $arqueoActivo->increment('total_efectivo_sistema', $montoMismoTurno);
                        }
                        PagoVenta::where('id_venta', $venta->id)
                            ->where('arqueo_caja_id', $arqueoActivo->id)
                            ->update(['metodo_pago' => $nuevoMetodoPago]);
                        $arqueoAjustadoId = $arqueoActivo->id;
                    }
                    $resolucionCaja = 'turno_abierto';
                } else {
                    // Turno pasado cerrado o sin gaveta: no alterar arqueo cerrado; dejar ajuste neto en pagos_ventas para reportes
                    if ($pagadoAnterior > 0) {
                        PagoVenta::create([
                            'id_venta'       => $venta->id,
                            'arqueo_caja_id' => null,
                            'id_cliente'     => $nuevoIdCliente,
                            'id_usuario'     => $usuarioId,
                            'monto'          => -$pagadoAnterior,
                            'metodo_pago'    => $metodoAnterior,
                            'observacion'    => "Reclasificación método por corrección Nota #{$numeroIdentNuevo}",
                            'fecha'          => $venta->fecha,
                        ]);
                        PagoVenta::create([
                            'id_venta'       => $venta->id,
                            'arqueo_caja_id' => null,
                            'id_cliente'     => $nuevoIdCliente,
                            'id_usuario'     => $usuarioId,
                            'monto'          => $pagadoAnterior,
                            'metodo_pago'    => $nuevoMetodoPago,
                            'observacion'    => "Reclasificación a {$nuevoMetodoPago} por corrección Nota #{$numeroIdentNuevo}",
                            'fecha'          => $venta->fecha,
                        ]);
                    }
                    $resolucionCaja = $ctx['es_dia_anterior_o_cerrado'] ? 'solo_digitacion' : 'sin_gaveta';
                }
            } else {
                // Hubo diferencia real de dinero ($diferenciaDinero != 0)
                $metodoParaDif = $request->input('metodo_diferencia')
                    ?: ($nuevoMetodoPago !== 'Por Pagar' ? $nuevoMetodoPago : $ctx['metodo_sugerido']);

                if ($ctx['es_turno_abierto'] && $arqueoActivo) {
                    // Turno abierto actual -> ajustar en arqueo abierto actual (cero doble conteo)
                    $arqueoAjustadoId = $arqueoActivo->id;
                    $resolucionCaja   = 'turno_abierto';

                    if ($diferenciaDinero > 0) {
                        PagoVenta::create([
                            'id_venta'       => $venta->id,
                            'arqueo_caja_id' => $arqueoActivo->id,
                            'id_cliente'     => $nuevoIdCliente,
                            'id_usuario'     => $usuarioId,
                            'monto'          => $diferenciaDinero,
                            'metodo_pago'    => $metodoParaDif,
                            'observacion'    => "Diferencia cobrada por corrección Nota #{$numeroIdentNuevo}",
                            'fecha'          => now(),
                        ]);
                        $arqueoActivo->increment($metodoParaDif === 'QR' ? 'total_qr_sistema' : 'total_efectivo_sistema', $diferenciaDinero);
                    } else {
                        $devolver = abs($diferenciaDinero);
                        if ($metodoParaDif === 'Efectivo') {
                            if ($arqueoActivo->efectivo_esperado < $devolver) {
                                throw new \RuntimeException("Efectivo insuficiente en Gaveta para devolver {$sim} " . number_format($devolver, 2) . " (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                            }
                            MovimientoCaja::create([
                                'arqueo_caja_id' => $arqueoActivo->id,
                                'id_usuario'     => $usuarioId,
                                'id_venta'       => $venta->id,
                                'tipo'           => 'egreso_devolucion',
                                'metodo_pago'    => 'Efectivo',
                                'monto'          => $devolver,
                                'motivo'         => "Devolución por corrección Nota #{$numeroIdentNuevo} ({$motivoTexto})",
                                'fecha'          => now(),
                            ]);
                            $arqueoActivo->increment('total_egresos', $devolver);
                        } else {
                            MovimientoCaja::create([
                                'arqueo_caja_id' => $arqueoActivo->id,
                                'id_usuario'     => $usuarioId,
                                'id_venta'       => $venta->id,
                                'tipo'           => 'egreso_devolucion',
                                'metodo_pago'    => 'QR',
                                'monto'          => $devolver,
                                'motivo'         => "Devolución QR por corrección Nota #{$numeroIdentNuevo} ({$motivoTexto})",
                                'fecha'          => now(),
                            ]);
                            $descuentoQr = min((float) $arqueoActivo->total_qr_sistema, $devolver);
                            if ($descuentoQr > 0) {
                                $arqueoActivo->decrement('total_qr_sistema', $descuentoQr);
                            }
                        }
                        // Ajuste en pagos_ventas con arqueo_caja_id=null para que finanzas() cuadre sin duplicar resta en Gaveta
                        PagoVenta::create([
                            'id_venta'       => $venta->id,
                            'arqueo_caja_id' => null,
                            'id_cliente'     => $nuevoIdCliente,
                            'id_usuario'     => $usuarioId,
                            'monto'          => -$devolver,
                            'metodo_pago'    => $metodoParaDif,
                            'observacion'    => "Devolución en turno por corrección Nota #{$numeroIdentNuevo}",
                            'fecha'          => $venta->fecha,
                        ]);
                    }
                } elseif ($ctx['es_dia_anterior_o_cerrado']) {
                    // Día anterior o arqueo cerrado -> exigir selección explícita
                    $resPasada = $request->input('resolucion_caja_pasada');
                    if (!in_array($resPasada, ['ajuste_caja_hoy', 'solo_digitacion'], true)) {
                        throw new \RuntimeException('Esta venta pertenece a un día o turno anterior. Selecciona si hubo movimiento físico de dinero hoy o si fue solo error de digitación.');
                    }

                    if ($resPasada === 'ajuste_caja_hoy') {
                        if (!$arqueoActivo) {
                            throw new \RuntimeException('Para registrar el cobro o devolución física de la diferencia hoy debes tener un turno abierto en Gaveta de Efectivo (o elige "Fue solo error de digitación").');
                        }
                        $resolucionCaja   = 'ajuste_caja_hoy';
                        $arqueoAjustadoId = $arqueoActivo->id;

                        if ($diferenciaDinero > 0) {
                            // Ingreso en caja hoy por MovimientoCaja (sin tocar total_efectivo_sistema cuando es Efectivo para evitar doble conteo)
                            MovimientoCaja::create([
                                'arqueo_caja_id' => $arqueoActivo->id,
                                'id_usuario'     => $usuarioId,
                                'id_venta'       => $venta->id,
                                'tipo'           => 'ingreso_extra',
                                'metodo_pago'    => $metodoParaDif,
                                'monto'          => $diferenciaDinero,
                                'motivo'         => "Cobro diferencia hoy por corrección Nota #{$numeroIdentNuevo} (Motivo: {$motivoTexto})",
                                'fecha'          => now(),
                            ]);
                            if ($metodoParaDif === 'QR') {
                                $arqueoActivo->increment('total_qr_sistema', $diferenciaDinero);
                            }
                            // PagoVenta con arqueo_caja_id=null para que finanzas() cuente el ingreso hoy sin duplicarlo en Gaveta
                            PagoVenta::create([
                                'id_venta'       => $venta->id,
                                'arqueo_caja_id' => null,
                                'id_cliente'     => $nuevoIdCliente,
                                'id_usuario'     => $usuarioId,
                                'monto'          => $diferenciaDinero,
                                'metodo_pago'    => $metodoParaDif,
                                'observacion'    => "Cobro diferencia hoy por corrección Nota #{$numeroIdentNuevo}",
                                'fecha'          => now(),
                            ]);
                        } else {
                            $devolver = abs($diferenciaDinero);
                            if ($metodoParaDif === 'Efectivo') {
                                if ($arqueoActivo->efectivo_esperado < $devolver) {
                                    throw new \RuntimeException("Efectivo insuficiente en Gaveta de hoy para devolver {$sim} " . number_format($devolver, 2) . " (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                                }
                                MovimientoCaja::create([
                                    'arqueo_caja_id' => $arqueoActivo->id,
                                    'id_usuario'     => $usuarioId,
                                    'id_venta'       => $venta->id,
                                    'tipo'           => 'egreso_devolucion',
                                    'metodo_pago'    => 'Efectivo',
                                    'monto'          => $devolver,
                                    'motivo'         => "Devolución física hoy por corrección Nota #{$numeroIdentNuevo} (Motivo: {$motivoTexto})",
                                    'fecha'          => now(),
                                ]);
                                $arqueoActivo->increment('total_egresos', $devolver);
                            } else {
                                MovimientoCaja::create([
                                    'arqueo_caja_id' => $arqueoActivo->id,
                                    'id_usuario'     => $usuarioId,
                                    'id_venta'       => $venta->id,
                                    'tipo'           => 'egreso_devolucion',
                                    'metodo_pago'    => 'QR',
                                    'monto'          => $devolver,
                                    'motivo'         => "Devolución QR hoy por corrección Nota #{$numeroIdentNuevo} (Motivo: {$motivoTexto})",
                                    'fecha'          => now(),
                                ]);
                                $descuentoQr = min((float) $arqueoActivo->total_qr_sistema, $devolver);
                                if ($descuentoQr > 0) {
                                    $arqueoActivo->decrement('total_qr_sistema', $descuentoQr);
                                }
                            }
                            PagoVenta::create([
                                'id_venta'       => $venta->id,
                                'arqueo_caja_id' => null,
                                'id_cliente'     => $nuevoIdCliente,
                                'id_usuario'     => $usuarioId,
                                'monto'          => -$devolver,
                                'metodo_pago'    => $metodoParaDif,
                                'observacion'    => "Devolución física hoy por corrección Nota #{$numeroIdentNuevo}",
                                'fecha'          => now(),
                            ]);
                        }
                    } else {
                        // Opción 2: Solo error de digitación (ni el arqueo pasado ni la caja de hoy reciben movimiento)
                        $resolucionCaja = 'solo_digitacion';
                        PagoVenta::create([
                            'id_venta'       => $venta->id,
                            'arqueo_caja_id' => null,
                            'id_cliente'     => $nuevoIdCliente,
                            'id_usuario'     => $usuarioId,
                            'monto'          => $diferenciaDinero,
                            'metodo_pago'    => $metodoParaDif,
                            'observacion'    => "Ajuste contable sin caja (error digitación) Nota #{$numeroIdentNuevo}",
                            'fecha'          => $venta->fecha,
                        ]);
                    }
                } else {
                    // Venta de hoy registrada sin Gaveta abierta y sin turno abierto actual
                    $resolucionCaja = 'sin_gaveta';
                    PagoVenta::create([
                        'id_venta'       => $venta->id,
                        'arqueo_caja_id' => null,
                        'id_cliente'     => $nuevoIdCliente,
                        'id_usuario'     => $usuarioId,
                        'monto'          => $diferenciaDinero,
                        'metodo_pago'    => $metodoParaDif,
                        'observacion'    => "Ajuste por corrección Nota #{$numeroIdentNuevo}",
                        'fecha'          => $venta->fecha,
                    ]);
                }
            }

            // 6. Desglose tributario y guardado final de Venta (conservando fecha original intacta)
            $peruActivo   = Configuracion::modalidadPeruActiva();
            $configFiscal = ConfiguracionFiscal::datos();
            $desglose     = $peruActivo
                ? $configFiscal->calcularDesglose($totalNuevo)
                : [
                    'total'              => $totalNuevo,
                    'descuento'          => 0.0,
                    'subtotal_gravado'   => 0.0,
                    'subtotal_exonerado' => $totalNuevo,
                    'igv'                => 0.0,
                ];

            $venta->id_cliente                = $nuevoIdCliente;
            $venta->cliente                   = $nuevoClienteNombre;
            $venta->tipo_tarifa               = $request->input('tipo_tarifa', $venta->tipo_tarifa ?: 'Ocasional');
            $venta->metodo_pago               = $nuevoMetodoPago;
            $venta->metodo_adelanto           = ($nuevoMetodoPago === 'Por Pagar' && $nuevoPagado > 0) ? ($venta->metodo_adelanto ?: $ctx['metodo_sugerido']) : null;
            $venta->monto_pagado              = $nuevoPagado;
            $venta->saldo_pendiente           = $nuevoSaldo;
            $venta->condicion_pago            = $nuevaCondicion;
            $venta->estado                    = $nuevoEstado;
            $venta->total                     = $totalNuevo;
            $venta->subtotal_gravado          = $desglose['subtotal_gravado'];
            $venta->subtotal_exonerado        = $desglose['subtotal_exonerado'];
            $venta->igv                       = $desglose['igv'];
            $venta->descuento                 = $desglose['descuento'];
            $venta->fue_corregida             = true;
            $venta->correcciones_count        = intval($venta->correcciones_count ?? 0) + 1;
            $venta->id_usuario_correccion     = $usuarioId;
            $venta->fecha_correccion          = now();
            $venta->motivo_correccion         = $motivoTexto;
            $venta->monto_anterior_correccion = $totalAnterior;
            $venta->save();

            // 7. Bitácora histórica de corrección
            VentaCorreccion::create([
                'id_venta'                => $venta->id,
                'id_usuario'              => $usuarioId,
                'fecha_correccion'        => now(),
                'motivo'                  => $motivoTexto,
                'monto_anterior'          => $totalAnterior,
                'monto_nuevo'             => $totalNuevo,
                'diferencia'              => round($totalNuevo - $totalAnterior, 2),
                'resolucion_caja'         => $resolucionCaja,
                'arqueo_caja_ajustado_id' => $arqueoAjustadoId,
                'resumen_cambios'         => [
                    'datos'         => $datosAudit,
                    'items'         => $itemsAudit,
                    'metodo_ajuste' => $diferenciaDinero != 0 ? ($metodoParaDif ?? 'Efectivo') : null,
                ],
            ]);

            DB::commit();

            return redirect()->route('ventas.show', $venta->id)
                ->with('success', "¡Nota #{$venta->numero_identificador} corregida con éxito! Se conservó su fecha original, el inventario se ajustó únicamente por diferencia y quedó registrada la auditoría.");

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'No se pudo guardar la corrección: ' . $e->getMessage());
        }
    }

    private function obtenerMensajeBloqueoMesCerrado(Venta $venta): ?string
    {
        if (empty($venta->fecha)) {
            return null;
        }
        $mesVenta = Carbon::parse($venta->fecha)->format('Y-m');
        if (CierreMes::where('mes', $mesVenta)->where('estado', 'Cerrado')->exists()) {
            return "Esta venta pertenece al período {$mesVenta}, el cual cuenta con un Cierre de Mes Oficial congelado. Un Administrador debe reabrir ese mes en Reportes → Cierre de Mes antes de modificar o anular ventas de ese período.";
        }
        return null;
    }

    private function validarVentaCorregible(Venta $venta): ?string
    {
        if ($venta->estado === 'Anulada') {
            return 'No se puede corregir una venta que ya fue anulada.';
        }
        if ($venta->es_comprobante_electronico && $venta->estado_sunat === 'ACEPTADO') {
            return 'Este comprobante electrónico ya fue ACEPTADO ante impuestos (SUNAT) y no puede corregirse directamente.';
        }
        if (!empty($venta->comprobante_consolidado_id)) {
            return "Esta nota ya fue consolidada en el comprobante #{$venta->comprobante_consolidado_id}. Anula la consolidación primero para poder corregirla.";
        }
        if ($venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0) {
            return 'Este comprobante consolida múltiples notas internas. Anula el comprobante consolidado primero si requieres corregir alguna nota.';
        }
        if ($msgMes = $this->obtenerMensajeBloqueoMesCerrado($venta)) {
            return $msgMes;
        }
        return null;
    }

    private function analizarContextoCajaVenta(Venta $venta, ?ArqueoCaja $arqueoActivo): array
    {
        $pagadoAnterior = round(floatval($venta->monto_pagado ?? 0), 2);
        $pagos = $venta->relationLoaded('pagos') ? $venta->pagos : $venta->pagos()->get();

        $pagosTurnoAbierto = $arqueoActivo
            ? $pagos->where('arqueo_caja_id', $arqueoActivo->id)
            : collect();

        $pagosTurnoCerrado = $pagos->filter(function ($p) use ($arqueoActivo) {
            return !empty($p->arqueo_caja_id) && (!$arqueoActivo || intval($p->arqueo_caja_id) !== intval($arqueoActivo->id));
        });

        $esDeOtroDia = !empty($venta->fecha) && Carbon::parse($venta->fecha)->lt(Carbon::today());
        $esTurnoAbierto = $arqueoActivo !== null && $pagosTurnoAbierto->isNotEmpty() && $pagosTurnoCerrado->isEmpty();
        $esDiaAnteriorOCerrado = !$esTurnoAbierto && ($pagosTurnoCerrado->isNotEmpty() || $esDeOtroDia);

        $ultimoPago = $pagos->sortByDesc('id')->first();
        $metodoSugerido = 'Efectivo';
        if ($ultimoPago && $ultimoPago->metodo_pago === 'QR') {
            $metodoSugerido = 'QR';
        } elseif ($venta->metodo_pago === 'QR' || $venta->metodo_adelanto === 'QR') {
            $metodoSugerido = 'QR';
        }

        return [
            'pagado_anterior'          => $pagadoAnterior,
            'es_turno_abierto'         => $esTurnoAbierto,
            'es_dia_anterior_o_cerrado'=> $esDiaAnteriorOCerrado,
            'metodo_sugerido'          => $metodoSugerido,
        ];
    }
}
