<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Venta;
use App\Models\Producto;
use App\Models\Movimiento;
use App\Models\User;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\ConfiguracionFiscal;
use App\Models\ArqueoCaja;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class VentaController extends Controller
{
    // 1. Mostrar el historial de ventas y análisis de compradores
    public function index(Request $request)
    {
        $query = Venta::with(['usuario', 'usuarioAnulacion', 'pagos', 'ventaOrigen', 'comprobanteConsolidado', 'notasConsolidadas', 'clienteRelacionado']);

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
            } elseif ($ft === 'fisicas') {
                $query->whereNull('serie')
                      ->where(function ($s) {
                          $s->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                      })
                      ->where('numero_nota', 'NOT LIKE', 'SYS-%');
            } elseif ($ft === 'sistema') {
                $query->where(function ($s) {
                    $s->where('numero_nota', 'LIKE', 'SYS-%')
                      ->orWhereNotNull('serie');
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

        return view('ventas.index', compact(
            'ventas', 'cajeros', 'totalFacturado', 'totalCompletadas',
            'totalFisicas', 'totalAnuladas', 'totalVentasCount',
            'compradores', 'clientesRegulares'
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

    // 3. Anular venta con registro de auditoría (motivo, usuario y fecha)
    public function anular(Request $request, $id)
    {
        if (auth()->check() && !auth()->user()->tienePermiso('anular_ventas')) {
            return back()->with('error', 'No tienes permiso para anular ventas. Contacta a un administrador.');
        }

        $request->validate([
            'motivo' => 'required|string|min:3',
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

            if (!empty($venta->comprobante_consolidado_id)) {
                DB::rollBack();
                return back()->with('error', "Esta nota ya fue consolidada en el comprobante #{$venta->comprobante_consolidado_id}. Para anularla, debes anular primero el comprobante consolidado.");
            }

            $esConsolidado = $venta->notasConsolidadas && $venta->notasConsolidadas->count() > 0;
            $motivoTexto   = trim($request->motivo);
            $usuarioId     = Auth::id() ?? 1;

            if ($esConsolidado) {
                // Si anulamos un comprobante consolidado, NO devolvemos stock físico (las notas T001 siguen siendo válidas)
                // y liberamos las notas originales para que puedan volver a facturarse/consolidarse si se desea.
                Venta::where('comprobante_consolidado_id', $venta->id)->update([
                    'comprobante_consolidado_id' => null
                ]);
            } else {
                // Venta normal o Boleta/Factura emitida directamente desde POS -> devolver stock con bloqueo concurrente
                foreach ($venta->detalles as $detalle) {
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
                        $movimiento->motivo         = 'Devolución por Anulación #' . ($venta->numero_nota ?? ('SYS-' . str_pad($venta->id, 6, '0', STR_PAD_LEFT))) . $textoUnidad . ' (Motivo: ' . $motivoTexto . ')';
                        $movimiento->id_usuario     = $usuarioId;
                        $movimiento->fecha          = now();
                        $movimiento->save();
                    }
                }

                // Revertir montos en el turno de caja ABIERTO si hubo pagos registrados en esta sesión activa
                $arqueoActivo = ArqueoCaja::sesionActivaLocked();
                if ($arqueoActivo) {
                    $pagosEnTurno = $venta->pagos->where('arqueo_caja_id', $arqueoActivo->id);
                    $montoEfectivoTurno = round((float) $pagosEnTurno->where('metodo_pago', '!=', 'QR')->sum('monto'), 2);
                    $montoQrTurno       = round((float) $pagosEnTurno->where('metodo_pago', 'QR')->sum('monto'), 2);
                    $sim = Configuracion::monedaSimbolo();

                    if ($montoEfectivoTurno > 0) {
                        if ($arqueoActivo->efectivo_esperado < $montoEfectivoTurno) {
                            throw new \RuntimeException("Efectivo insuficiente en Gaveta para devolver {$sim} " . number_format($montoEfectivoTurno, 2) . " por anulación (Disponible: {$sim} " . number_format($arqueoActivo->efectivo_esperado, 2) . ").");
                        }
                        \App\Models\MovimientoCaja::create([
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
                        \App\Models\MovimientoCaja::create([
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
                }
            }

            // 2. Marcar la venta como anulada con trazabilidad completa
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
            return back()->with('success', $msg)->with('anulada_id', $venta->id);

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
            'pagos.usuario',
            'clienteRelacionado',
            'notasConsolidadas.detalles.producto',
            'comprobanteConsolidado'
        ])->findOrFail($id);

        $configFiscal = ConfiguracionFiscal::datos();
        $monedaSimbolo = Configuracion::monedaSimbolo();

        return view('ventas.show', compact('venta', 'configFiscal', 'monedaSimbolo'));
    }
}
