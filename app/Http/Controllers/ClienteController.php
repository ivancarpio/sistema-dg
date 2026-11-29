<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::with([
            'ventas' => function ($q) {
                $q->where('estado', '!=', 'Anulada');
            },
            'pagos' => function ($q) {
                $q->orderBy('fecha', 'desc');
            },
            'pagos.usuario',
            'pagos.venta'
        ]);

        // Buscador Inteligente Multi-Palabra
        if ($request->filled('buscar')) {
            $b = trim($request->buscar);
            $palabras = array_filter(explode(' ', $b));
            $query->where(function ($q) use ($palabras) {
                foreach ($palabras as $p) {
                    $q->where(function($sub) use ($p) {
                        $sub->where('nombre', 'LIKE', "%{$p}%")
                            ->orWhere('razon_social', 'LIKE', "%{$p}%")
                            ->orWhere('telefono', 'LIKE', "%{$p}%")
                            ->orWhere('numero_documento', 'LIKE', "%{$p}%")
                            ->orWhere('ci_nit', 'LIKE', "%{$p}%")
                            ->orWhere('direccion', 'LIKE', "%{$p}%");
                    });
                }
            });
        }

        $clientes = $query->orderBy('nombre', 'asc')->get();

        // Estadísticas
        $totalClientes = $clientes->count();
        $clientesConDeuda = $clientes->filter(fn($c) => $c->saldo_pendiente_total > 0)->count();
        $totalDeudaPorCobrar = $clientes->sum(fn($c) => $c->saldo_pendiente_total);
        $totalCompradoHistorico = $clientes->sum(fn($c) => $c->total_comprado);

        // Filtro por estado de cuenta
        if ($request->filled('estado')) {
            if ($request->estado === 'deuda') {
                $clientes = $clientes->filter(fn($c) => $c->saldo_pendiente_total > 0);
            } elseif ($request->estado === 'al_dia') {
                $clientes = $clientes->filter(fn($c) => $c->saldo_pendiente_total == 0);
            }
        }

        // Historial global de cobros para auditoría (excluye pagos de notas anuladas)
        $ultimosCobrosGlobales = \App\Models\PagoVenta::with(['cliente', 'usuario', 'venta'])
            ->whereHas('venta', function ($q) {
                $q->where('estado', '!=', 'Anulada');
            })
            ->orderBy('fecha', 'desc')
            ->take(500)
            ->get();

        // Auditoría de Créditos (ventas al crédito otorgadas: quién debe, desde qué fecha, cuánto adelantó y cuándo liquidó)
        $ventasCredito = Venta::with(['clienteModel', 'usuario', 'pagos.usuario'])
            ->where('estado', '!=', 'Anulada')
            ->whereNull('comprobante_consolidado_id')
            ->where(function ($q) {
                $q->where('metodo_pago', 'Por Pagar')
                  ->orWhere('condicion_pago', 'CREDITO')
                  ->orWhere('saldo_pendiente', '>', 0);
            })
            ->orderByRaw('CASE WHEN saldo_pendiente > 0 THEN 0 ELSE 1 END')
            ->orderBy('fecha', 'desc')
            ->take(500)
            ->get();

        $auditoriaCreditos = $ventasCredito->map(function ($v) {
            $total = round(floatval($v->total ?? 0), 2);
            $saldo = max(0, round(floatval($v->saldo_pendiente ?? 0), 2));
            $pagado = max(0, round(floatval($v->monto_pagado ?? max(0, $total - $saldo)), 2));

            $fechaInicio = \Carbon\Carbon::parse($v->fecha);
            $pagosOrdenados = $v->pagos->sortBy('fecha')->values();
            $ultimoPago = $pagosOrdenados->last();
            $fechaUltimoPago = $ultimoPago ? \Carbon\Carbon::parse($ultimoPago->fecha) : null;

            if ($saldo > 0) {
                $estadoCredito = $pagado > 0 ? 'parcial' : 'pendiente';
                $diasTranscurridos = (int) $fechaInicio->copy()->startOfDay()->diffInDays(now()->startOfDay());
            } else {
                $estadoCredito = 'pagado';
                $fechaRef = $fechaUltimoPago ?? $fechaInicio;
                $diasTranscurridos = (int) $fechaInicio->copy()->startOfDay()->diffInDays($fechaRef->copy()->startOfDay());
            }

            return (object) [
                'venta_id'          => $v->id,
                'id_cliente'        => $v->id_cliente,
                'cliente_nombre'    => $v->clienteModel->nombre ?? ($v->cliente ?: 'Cliente'),
                'cliente_telefono'  => $v->clienteModel->telefono ?? null,
                'numero_nota'       => $v->numero_identificador,
                'fecha_credito'     => $fechaInicio,
                'fecha_ultimo_pago' => $fechaUltimoPago,
                'dias'              => max(0, $diasTranscurridos),
                'monto_credito'     => $total,
                'monto_pagado'      => $pagado,
                'saldo_pendiente'   => $saldo,
                'estado_credito'    => $estadoCredito,
                'cajero_otorgo'     => $v->usuario->name ?? 'Sistema',
                'ultimo_cobrador'   => $ultimoPago?->usuario?->name,
                'pagos'             => $pagosOrdenados,
                'puede_cobrar'      => ($saldo > 0 && !empty($v->id_cliente)),
            ];
        });

        $creditosPendientesCount = $auditoriaCreditos->whereIn('estado_credito', ['pendiente', 'parcial'])->count();

        return view('clientes.index', compact(
            'clientes',
            'totalClientes',
            'clientesConDeuda',
            'totalDeudaPorCobrar',
            'totalCompradoHistorico',
            'ultimosCobrosGlobales',
            'auditoriaCreditos',
            'creditosPendientesCount'
        ));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre'                   => 'required|string|max:255',
            'tipo_documento_identidad' => 'nullable|in:0,1,4,6',
            'numero_documento'         => 'nullable|string|max:50',
            'razon_social'             => 'nullable|string|max:255',
            'telefono'                 => 'nullable|string|max:50',
            'ci_nit'                   => 'nullable|string|max:50',
            'direccion'                => 'nullable|string|max:255',
            'email'                    => 'nullable|email|max:100',
            'notas'                    => 'nullable|string',
        ], [
            'nombre.required' => 'El nombre del cliente es obligatorio.',
        ]);

        $numDoc = trim((string) ($request->numero_documento ?: $request->ci_nit));
        $ciNit  = trim((string) ($request->ci_nit ?: $request->numero_documento));
        $tipoDoc = $request->input('tipo_documento_identidad');
        if (empty($tipoDoc) && $numDoc !== '') {
            if (strlen($numDoc) === 11 && ctype_digit($numDoc)) {
                $tipoDoc = '6';
            } elseif (strlen($numDoc) === 8 && ctype_digit($numDoc)) {
                $tipoDoc = '1';
            } else {
                $tipoDoc = '0';
            }
        }

        $cliente = Cliente::create([
            'nombre'                   => trim($request->nombre),
            'tipo_documento_identidad' => $tipoDoc ?: '0',
            'numero_documento'         => $numDoc !== '' ? $numDoc : null,
            'razon_social'             => $request->razon_social ? trim($request->razon_social) : null,
            'telefono'                 => $request->telefono ? trim($request->telefono) : null,
            'ci_nit'                   => $ciNit !== '' ? $ciNit : null,
            'direccion'                => $request->direccion ? trim($request->direccion) : null,
            'email'                    => $request->email ? trim($request->email) : null,
            'notas'                    => $request->notas ? trim($request->notas) : null,
        ]);

        // Si la petición viene vía AJAX (desde el POS)
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'cliente' => $cliente,
                'mensaje' => '¡Cliente registrado con éxito!',
            ]);
        }

        return back()->with('success', '¡Cliente registrado con éxito en el sistema!');
    }

    public function show($id)
    {
        $cliente = Cliente::with([
            'ventas' => function ($q) {
                $q->orderBy('fecha', 'desc');
            },
            'ventas.detalles.producto',
            'pagos' => function ($q) {
                $q->orderBy('fecha', 'desc');
            },
            'pagos.usuario',
            'pagos.venta'
        ])->findOrFail($id);

        return view('clientes.show', compact('cliente'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nombre'                   => 'required|string|max:255',
            'tipo_documento_identidad' => 'nullable|in:0,1,4,6',
            'numero_documento'         => 'nullable|string|max:50',
            'razon_social'             => 'nullable|string|max:255',
            'telefono'                 => 'nullable|string|max:50',
            'ci_nit'                   => 'nullable|string|max:50',
            'direccion'                => 'nullable|string|max:255',
            'email'                    => 'nullable|email|max:100',
        ]);

        $cliente = Cliente::findOrFail($id);

        $numDoc = trim((string) ($request->numero_documento ?: $request->ci_nit));
        $ciNit  = trim((string) ($request->ci_nit ?: $request->numero_documento));
        $tipoDoc = $request->input('tipo_documento_identidad');
        if (empty($tipoDoc) && $numDoc !== '') {
            if (strlen($numDoc) === 11 && ctype_digit($numDoc)) {
                $tipoDoc = '6';
            } elseif (strlen($numDoc) === 8 && ctype_digit($numDoc)) {
                $tipoDoc = '1';
            } else {
                $tipoDoc = $cliente->tipo_documento_identidad ?: '0';
            }
        }

        $cliente->update([
            'nombre'                   => trim($request->nombre),
            'tipo_documento_identidad' => $tipoDoc ?: '0',
            'numero_documento'         => $numDoc !== '' ? $numDoc : null,
            'razon_social'             => $request->razon_social ? trim($request->razon_social) : null,
            'telefono'                 => $request->telefono ? trim($request->telefono) : null,
            'ci_nit'                   => $ciNit !== '' ? $ciNit : null,
            'direccion'                => $request->direccion ? trim($request->direccion) : null,
            'email'                    => $request->email ? trim($request->email) : null,
            'notas'                    => $request->notas ? trim($request->notas) : null,
        ]);

        return back()->with('success', '¡Datos del cliente actualizados correctamente!');
    }

    public function destroy($id)
    {
        try {
            $cliente = Cliente::findOrFail($id);
            
            // Verificar si tiene saldo pendiente (Bloqueo absoluto)
            if ($cliente->saldo_pendiente_total > 0) {
                $sim = Configuracion::monedaSimbolo();
                return back()->withErrors(['No se puede eliminar al cliente "' . $cliente->nombre . '" porque tiene un saldo pendiente de ' . $sim . ' ' . number_format($cliente->saldo_pendiente_total, 2) . '. El cliente debe liquidar su deuda antes de ser eliminado del sistema.']);
            }

            // Desvincular ventas históricas sin perder los comprobantes
            $cliente->ventas()->update(['id_cliente' => null]);

            $nombre = $cliente->nombre;
            $cliente->delete();
            return back()->with('success', "¡Cliente '{$nombre}' eliminado del sistema correctamente!");
        } catch (\Exception $e) {
            return back()->withErrors('Error al eliminar cliente: ' . $e->getMessage());
        }
    }

    // Registrar abono o pago de deuda de un cliente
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
            'monto_abono.min'      => "El monto mínimo a cobrar es {$sim} 0.50.",
            'metodo_pago.required' => 'Debes seleccionar el método de pago del cobro.',
        ]);

        DB::beginTransaction();
        try {
            $cliente = Cliente::lockForUpdate()->findOrFail($id);
            $saldoPendienteTotal = floatval($cliente->saldo_pendiente_total);

            if ($saldoPendienteTotal <= 0) {
                DB::rollBack();
                return back()->with('error', "El cliente '{$cliente->nombre}' no tiene deudas pendientes (Saldo: {$sim} 0.00).");
            }

            $esNotaEspecifica = $request->filled('id_venta') && $request->id_venta !== 'todas';
            if ($esNotaEspecifica) {
                $ventas = $cliente->ventas()
                    ->where('id', $request->id_venta)
                    ->whereNull('comprobante_consolidado_id')
                    ->where('estado', '!=', 'Anulada')
                    ->where('saldo_pendiente', '>', 0)
                    ->lockForUpdate()
                    ->get();
                if ($ventas->isEmpty()) {
                    DB::rollBack();
                    return back()->with('error', 'La nota seleccionada ya está pagada, anulada o consolidada.');
                }
                $topeCobro = round(floatval($ventas->first()->saldo_pendiente ?? 0), 2);
            } else {
                $ventas = $cliente->ventas()
                    ->whereNull('comprobante_consolidado_id')
                    ->where('estado', '!=', 'Anulada')
                    ->where('saldo_pendiente', '>', 0)
                    ->orderBy('fecha', 'asc')
                    ->lockForUpdate()
                    ->get();
                $topeCobro = round(floatval($ventas->sum('saldo_pendiente')), 2);
            }

            $abonoTotal = round(min($topeCobro, floatval($request->monto_abono)), 2);
            $montoRestante = $abonoTotal;

            $arqueoActivo = \App\Models\ArqueoCaja::sesionActivaLocked();

            foreach ($ventas as $v) {
                if ($montoRestante <= 0) break;

                $saldoNota = floatval($v->saldo_pendiente ?? 0);
                $pagoNota = min($montoRestante, $saldoNota);

                $nuevoSaldoNota = max(0, round($saldoNota - $pagoNota, 2));
                $nuevoPagadoNota = round(floatval($v->monto_pagado ?? 0) + $pagoNota, 2);

                $v->monto_pagado = $nuevoPagadoNota;
                $v->saldo_pendiente = $nuevoSaldoNota;
                if ($nuevoSaldoNota == 0) {
                    $v->estado = 'Completada';
                }
                $v->save();

                \App\Models\PagoVenta::create([
                    'id_venta'       => $v->id,
                    'arqueo_caja_id' => $arqueoActivo?->id,
                    'id_cliente'     => $cliente->id,
                    'id_usuario'     => auth()->id() ?? 1,
                    'monto'          => $pagoNota,
                    'metodo_pago'    => $request->metodo_pago,
                    'observacion'    => $request->observacion ? trim($request->observacion) : 'Abono a cuenta de cliente',
                    'fecha'          => now(),
                ]);

                if ($arqueoActivo) {
                    if ($request->metodo_pago === 'QR') {
                        $arqueoActivo->increment('total_qr_sistema', $pagoNota);
                    } else {
                        $arqueoActivo->increment('total_efectivo_sistema', $pagoNota);
                    }
                }

                $montoRestante = round($montoRestante - $pagoNota, 2);
            }

            DB::commit();

            $saldoRestanteCliente = max(0, round(floatval($cliente->fresh()->saldo_pendiente_total), 2));
            $msg = "¡Cobro registrado! Se cobraron {$sim} " . number_format($abonoTotal, 2) . " a {$cliente->nombre} por {$request->metodo_pago}.";
            if ($saldoRestanteCliente == 0) {
                $msg .= " ¡La deuda total quedó 100% SALDADA (Al día)!";
            } elseif ($esNotaEspecifica) {
                $saldoNotaAct = max(0, round($topeCobro - $abonoTotal, 2));
                $msg .= $saldoNotaAct == 0
                    ? " Nota liquidada al 100%. Saldo global pendiente del cliente: {$sim} " . number_format($saldoRestanteCliente, 2) . "."
                    : " Saldo restante de la nota: {$sim} " . number_format($saldoNotaAct, 2) . ".";
            } else {
                $msg .= " Saldo pendiente restante: {$sim} " . number_format($saldoRestanteCliente, 2) . ".";
            }

            return back()->with('success', $msg);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Error al procesar el cobro: ' . $e->getMessage());
        }
    }

    // Endpoint AJAX para buscar clientes en tiempo real en el POS
    public function buscarAjax(Request $request)
    {
        $term = trim($request->query('q', ''));
        if (empty($term)) {
            $clientes = Cliente::orderBy('nombre', 'asc')->take(10)->get();
        } else {
            $palabras = array_filter(explode(' ', $term));
            $query = Cliente::query();
            foreach ($palabras as $p) {
                $query->where(function($sub) use ($p) {
                    $sub->where('nombre', 'LIKE', "%{$p}%")
                        ->orWhere('razon_social', 'LIKE', "%{$p}%")
                        ->orWhere('telefono', 'LIKE', "%{$p}%")
                        ->orWhere('numero_documento', 'LIKE', "%{$p}%")
                        ->orWhere('ci_nit', 'LIKE', "%{$p}%");
                });
            }
            $clientes = $query->orderBy('nombre', 'asc')->take(15)->get();
        }

        return response()->json($clientes);
    }
}
