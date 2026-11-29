<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Venta;
use App\Models\DetalleVenta;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\SerieComprobante;
use App\Models\ConfiguracionFiscal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class FacturacionConsolidadaController extends Controller
{
    /**
     * Vista principal de consolidación de Notas de Venta a Boleta o Factura
     */
    public function index(Request $request)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return redirect('/ventas')->with('warning', 'La consolidación de comprobantes SUNAT forma parte de la modalidad de Perú y está deshabilitada en Configuración.');
        }

        $configFiscal  = ConfiguracionFiscal::datos();
        $monedaSimbolo = Configuracion::monedaSimbolo();
        $paisOperacion = Configuracion::paisOperacion();

        // Clientes con al menos una Nota de Venta (T001 / interna) pendiente de consolidar
        $clientesConNotas = Cliente::whereHas('ventas', function($q) {
            $q->where(function($sub) {
                    $sub->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                })
              ->whereNull('comprobante_consolidado_id')
              ->where('estado', '!=', 'Anulada');
        })
        ->withCount(['ventas as notas_pendientes_count' => function($q) {
            $q->where(function($sub) {
                    $sub->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                })
              ->whereNull('comprobante_consolidado_id')
              ->where('estado', '!=', 'Anulada');
        }])
        ->orderBy('nombre')
        ->get();

        $clienteSeleccionado = null;
        $notasPendientes = collect();

        $clientesListaBusqueda = $clientesConNotas->map(function($c) {
            return [
                'id'        => $c->id,
                'nombre'    => $c->razon_social ?: $c->nombre,
                'documento' => $c->numero_documento ?: ($c->ci_nit ?: 'Sin documento'),
                'notas'     => $c->notas_pendientes_count,
            ];
        })->values();

        if ($request->filled('cliente_id')) {
            $clienteSeleccionado = Cliente::find($request->cliente_id);
            if ($clienteSeleccionado) {
                $notasPendientes = Venta::with(['detalles.producto', 'pagos'])
                    ->where('id_cliente', $clienteSeleccionado->id)
                    ->where(function($sub) {
                        $sub->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                    })
                    ->whereNull('comprobante_consolidado_id')
                    ->where('estado', '!=', 'Anulada')
                    ->orderBy('fecha', 'desc')
                    ->get();
            }
        }

        return view('ventas.consolidar', compact(
            'configFiscal', 'monedaSimbolo', 'paisOperacion',
            'clientesConNotas', 'clienteSeleccionado', 'notasPendientes', 'clientesListaBusqueda'
        ));
    }

    /**
     * Retorna las notas pendientes de un cliente en formato JSON (para carga dinámica)
     */
    public function notasCliente($id)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return response()->json(['success' => false, 'message' => 'Modalidad Perú / SUNAT deshabilitada en Configuración.'], 403);
        }

        $cliente = Cliente::findOrFail($id);
        $notas = Venta::with(['detalles.producto'])
            ->where('id_cliente', $cliente->id)
            ->where(function($sub) {
                $sub->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
            })
            ->whereNull('comprobante_consolidado_id')
            ->where('estado', '!=', 'Anulada')
            ->orderBy('fecha', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'cliente' => $cliente,
            'notas'   => $notas
        ]);
    }

    /**
     * Procesa la consolidación de las notas seleccionadas en un nuevo comprobante B001 o F001
     * ATENCIÓN: NO descuenta inventario (Kardex) porque las notas T001 ya lo hicieron al venderse.
     */
    public function procesar(Request $request)
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return redirect('/ventas')->with('error', 'La modalidad de Perú y Facturación SUNAT está deshabilitada en Configuración.');
        }

        $configFiscal  = ConfiguracionFiscal::datos();
        $monedaSimbolo = Configuracion::monedaSimbolo();

        $request->validate([
            'cliente_id'               => 'required|exists:clientes,id',
            'tipo_documento'           => 'required|in:01,03',
            'notas_ids'                => 'required|array|min:1',
            'notas_ids.*'              => 'exists:ventas,id',
            'tipo_documento_identidad' => 'nullable|in:0,1,4,6',
            'numero_documento'         => 'nullable|string|max:20',
            'razon_social'             => 'nullable|string|max:255',
            'direccion_cliente'        => 'nullable|string|max:255',
        ], [
            'cliente_id.required'     => 'Debes seleccionar un cliente.',
            'tipo_documento.required' => 'Debes seleccionar el tipo de comprobante (Boleta o Factura).',
            'notas_ids.required'      => 'Debes seleccionar al menos una nota de venta para consolidar.',
            'notas_ids.min'           => 'Debes seleccionar al menos una nota de venta para consolidar.',
        ]);

        $cliente = Cliente::findOrFail($request->cliente_id);
        $tipoDoc = $request->tipo_documento;

        // Datos propuestos sin guardar todavía hasta superar validaciones legales y de notas
        $docIngresado   = trim((string) $request->input('numero_documento', ''));
        $tipoDocCliForm = $request->input('tipo_documento_identidad');
        $razonForm      = trim((string) $request->input('razon_social', ''));
        $dirForm        = trim((string) $request->input('direccion_cliente', ''));

        $docNum = $docIngresado !== '' ? $docIngresado : trim((string) ($cliente->numero_documento ?: $cliente->ci_nit));
        $razonEfectiva = $razonForm !== '' ? $razonForm : trim((string) ($cliente->razon_social ?: $cliente->nombre));

        // 1. Validaciones de habilitación fiscal previas antes de mutar nada
        if ($tipoDoc === '01' && !$configFiscal->permite_facturas) {
            return back()->withInput()->with('error', 'La emisión de Facturas Electrónicas está deshabilitada. Actívala en Configuración -> Facturación y SUNAT.');
        }
        if ($tipoDoc === '03' && !$configFiscal->permite_boletas) {
            return back()->withInput()->with('error', 'La emisión de Boletas Electrónicas está deshabilitada en Configuración -> Facturación y SUNAT.');
        }

        if ($tipoDoc === '01') {
            if (strlen($docNum) !== 11 || !ctype_digit($docNum)) {
                return back()->withInput()->with('error', 'Para emitir Factura Electrónica debes ingresar un RUC válido de 11 dígitos numéricos para el cliente.');
            }
            if (empty($razonEfectiva)) {
                return back()->withInput()->with('error', 'Para emitir Factura Electrónica debes indicar la Razón Social del cliente.');
            }
        }

        DB::beginTransaction();
        try {
            // 2. Bloqueo pesimista sobre cliente y notas seleccionadas para prevenir doble consolidación concurrente
            $clienteLocked = Cliente::lockForUpdate()->findOrFail($cliente->id);

            $notasPrevias = Venta::whereIn('id', $request->notas_ids)->lockForUpdate()->get();
            if ($notasPrevias->isNotEmpty() && $notasPrevias->every(fn($n) => !empty($n->comprobante_consolidado_id))) {
                $idsConsolidados = $notasPrevias->pluck('comprobante_consolidado_id')->unique();
                if ($idsConsolidados->count() === 1) {
                    $compExistente = Venta::find($idsConsolidados->first());
                    if ($compExistente && $compExistente->estado !== 'Anulada') {
                        DB::rollBack();
                        return redirect()->route('ventas.show', $compExistente->id)->with('success',
                            "Comprobante Consolidado {$compExistente->numero_identificador} emitido correctamente."
                        );
                    }
                }
            }

            $notas = Venta::with(['detalles.producto', 'pagos'])
                ->whereIn('id', $request->notas_ids)
                ->where('id_cliente', $clienteLocked->id)
                ->where(function($sub) {
                    $sub->where('tipo_documento', 'T')->orWhereNull('tipo_documento');
                })
                ->whereNull('comprobante_consolidado_id')
                ->where('estado', '!=', 'Anulada')
                ->lockForUpdate()
                ->get();

            if ($notas->isEmpty()) {
                DB::rollBack();
                return back()->with('error', 'Las notas seleccionadas ya fueron consolidadas anteriormente o se encuentran anuladas.');
            }

            // Sumar importes y pagos reales heredados (nunca inventar deudas ni duplicar dinero)
            $totalVenta     = round($notas->sum('total'), 2);
            $totalPagado    = min($totalVenta, round($notas->sum(fn($n) => floatval($n->monto_pagado ?? $n->total)), 2));
            $saldoPendiente = max(0, round($totalVenta - $totalPagado, 2));

            // Validación regla SUNAT: Boleta > 700 requiere DNI/CE del cliente
            if ($tipoDoc === '03' && $totalVenta > 700.00) {
                if (empty($docNum) || strlen($docNum) < 7) {
                    DB::rollBack();
                    return back()->withInput()->with('error', "Regla SUNAT: Las Boletas de Venta mayores a {$monedaSimbolo} 700.00 requieren ingresar el DNI o documento de identidad del cliente en el Paso 3.");
                }
            }

            // Persistir actualización fiscal del cliente solo tras superar todas las validaciones
            $dirtyCli = false;
            if ($docIngresado !== '') {
                $clienteLocked->numero_documento = $docIngresado;
                $clienteLocked->ci_nit = $docIngresado;
                $clienteLocked->tipo_documento_identidad = $tipoDocCliForm ?: (strlen($docIngresado) === 11 ? '6' : (strlen($docIngresado) === 8 ? '1' : '0'));
                $dirtyCli = true;
            }
            if ($razonForm !== '') {
                $clienteLocked->razon_social = $razonForm;
                $dirtyCli = true;
            }
            if ($dirForm !== '') {
                $clienteLocked->direccion = $dirForm;
                $dirtyCli = true;
            }
            if ($dirtyCli) {
                $clienteLocked->save();
            }

            // Cálculo de desglose tributario
            $gravado = 0.00;
            $igv = 0.00;
            $exonerado = 0.00;

            if ($configFiscal->aplica_igv) {
                $gravado = round($totalVenta / (1 + ($configFiscal->porcentaje_igv / 100)), 2);
                $igv = round($totalVenta - $gravado, 2);
            } else {
                $exonerado = $totalVenta;
            }

            // Determinar método de pago consolidado realista a partir de las notas originales
            $metodosReales = $notas->map(fn($n) => $n->metodo_cobro_real)->filter()->unique()->values();
            if ($saldoPendiente > 0) {
                $metodoConsolidado = 'Por Pagar';
            } elseif ($metodosReales->count() === 1) {
                $m = $metodosReales->first();
                $metodoConsolidado = str_starts_with($m, 'Mixto') ? 'Efectivo' : ($m === 'Por Pagar' ? 'Efectivo' : $m);
            } else {
                $metodoConsolidado = 'Efectivo';
            }

            // 3. Generar número correlativo atómico con bloqueo pesimista
            $serieInfo = SerieComprobante::generarSiguiente($tipoDoc);

            // 4. Crear la nueva venta oficial (Comprobante Consolidado)
            $comprobante = new Venta();
            $comprobante->id_usuario         = Auth::id() ?? 1;
            $comprobante->id_cliente         = $clienteLocked->id;
            $comprobante->cliente            = $razonEfectiva;
            $comprobante->fecha              = now();
            $comprobante->tipo_documento     = $tipoDoc;
            $comprobante->serie              = $serieInfo['serie'];
            $comprobante->correlativo        = $serieInfo['correlativo'];
            $comprobante->numero_completo    = $serieInfo['numero_completo'];
            $comprobante->numero_nota        = $serieInfo['numero_completo'];
            $comprobante->total              = $totalVenta;
            $comprobante->subtotal_gravado   = $gravado;
            $comprobante->igv                = $igv;
            $comprobante->subtotal_exonerado = $exonerado;
            $comprobante->subtotal_inafecto  = 0.00;
            $comprobante->descuento          = 0.00;
            $comprobante->estado             = ($saldoPendiente > 0) ? 'Pendiente' : 'Completada';
            $comprobante->estado_sunat       = 'PENDIENTE';
            $comprobante->condicion_pago     = ($saldoPendiente > 0) ? 'CREDITO' : 'CONTADO';
            $comprobante->metodo_pago        = $metodoConsolidado;
            $comprobante->monto_pagado       = $totalPagado;
            $comprobante->saldo_pendiente    = $saldoPendiente;
            $comprobante->tipo_tarifa        = 'Regular';
            $comprobante->save();

            // Clonar detalles (sin tocar stock ni Kardex)
            foreach ($notas as $nota) {
                foreach ($nota->detalles as $detalle) {
                    DetalleVenta::create([
                        'id_venta'          => $comprobante->id,
                        'id_producto'       => $detalle->id_producto,
                        'unidad_medida'     => $detalle->unidad_medida,
                        'factor_conversion' => $detalle->factor_conversion ?: 1.0,
                        'cantidad'          => $detalle->cantidad,
                        'precio_unitario'   => $detalle->precio_unitario,
                        'subtotal'          => $detalle->subtotal,
                    ]);
                }
            }

            // Vincular las notas T001 con el ID del nuevo comprobante consolidado
            Venta::whereIn('id', $notas->pluck('id'))->update([
                'comprobante_consolidado_id' => $comprobante->id
            ]);

            DB::commit();

            return redirect()->route('ventas.show', $comprobante->id)->with('success',
                "¡Comprobante Consolidado {$comprobante->numero_identificador} emitido exitosamente con {$notas->count()} nota(s) de venta asociada(s)!"
            );

        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Error al procesar la consolidación: ' . $e->getMessage());
        }
    }
}
