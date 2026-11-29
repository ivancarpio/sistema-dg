<?php

namespace App\Http\Controllers;

use App\Models\ArqueoCaja;
use App\Models\CajaChicaMovimiento;
use App\Models\CategoriaGasto;
use App\Models\CierreMes;
use App\Models\Configuracion;
use App\Models\Empleado;
use App\Models\EmpleadoMovimiento;
use App\Models\Gasto;
use App\Models\MovimientoCaja;
use App\Models\Planilla;
use App\Models\PlanillaDetalle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PlanillaController extends Controller
{
    /**
     * Muestra la planilla del mes seleccionado con resumen contable y estado de pagos.
     */
    public function index(Request $request)
    {
        $periodoMes = $request->input('periodo', Carbon::now()->format('Y-m'));

        try {
            $fechaMes = Carbon::parse($periodoMes . '-01');
        } catch (\Throwable $e) {
            $periodoMes = Carbon::now()->format('Y-m');
            $fechaMes = Carbon::parse($periodoMes . '-01');
        }

        $mesesEspanol = [
            '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
            '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
            '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
        ];
        $nombreMes = $mesesEspanol[$fechaMes->format('m')] ?? 'Mes';
        $anio = $fechaMes->format('Y');

        $planilla = Planilla::with(['detalles.empleado', 'detalles.gasto', 'usuario'])
            ->where('periodo_mes', $periodoMes)
            ->first();

        $detalles = $planilla ? $planilla->detalles()->with('empleado')->get() : collect();

        // KPIs
        $totalEmpleados = $detalles->count();
        $totalPagados = $detalles->where('estado_pago', 'pagado')->count();
        $totalPendientes = $totalEmpleados - $totalPagados;

        $totalSueldosBase = (float) $detalles->sum('sueldo_base');
        $totalBonos = (float) $detalles->sum('total_bonos');
        $totalDescuentos = (float) $detalles->sum('total_descuentos');
        $totalAdelantos = (float) $detalles->sum('total_adelantos');
        $totalLiquidoPagable = (float) $detalles->sum('liquido_pagable');

        // Empleados activos que aún no están en la planilla
        $empleadosRegistradosIds = $detalles->pluck('empleado_id')->toArray();
        $empleadosFaltantes = Empleado::activos()
            ->whereNotIn('id', $empleadosRegistradosIds)
            ->count();

        $monedaSimbolo = Configuracion::monedaSimbolo();

        return view('rrhh.planillas.index', compact(
            'periodoMes',
            'fechaMes',
            'nombreMes',
            'anio',
            'planilla',
            'detalles',
            'totalEmpleados',
            'totalPagados',
            'totalPendientes',
            'totalSueldosBase',
            'totalBonos',
            'totalDescuentos',
            'totalAdelantos',
            'totalLiquidoPagable',
            'empleadosFaltantes',
            'monedaSimbolo'
        ));
    }

    /**
     * Genera o recalcula la planilla para el período indicado.
     * No modifica los registros de empleados cuyo sueldo ya figure como PAGADO.
     */
    public function generar(Request $request)
    {
        $periodoMes = $request->input('periodo', Carbon::now()->format('Y-m'));

        if (CierreMes::where('mes', $periodoMes)->where('estado', 'Cerrado')->exists()) {
            return back()->with('error', "No se puede generar o recalcular la planilla de {$periodoMes} porque ese mes tiene un Cierre de Mes Oficial congelado.");
        }

        $planilla = Planilla::where('periodo_mes', $periodoMes)->first();
        if ($planilla && $planilla->esCerrada()) {
            return back()->with('error', "La planilla del período {$periodoMes} está cerrada y no puede ser recalculada.");
        }

        try {
            DB::transaction(function () use ($periodoMes, &$planilla) {
                if (!$planilla) {
                    $planilla = Planilla::create([
                        'periodo_mes'           => $periodoMes,
                        'fecha_generacion'      => now(),
                        'estado'                => 'borrador',
                        'total_sueldos_base'    => 0,
                        'total_bonos'           => 0,
                        'total_descuentos'      => 0,
                        'total_adelantos'       => 0,
                        'total_liquido_pagable' => 0,
                        'user_id'               => Auth::id() ?? 1,
                        'observaciones'         => null,
                    ]);
                } else {
                    $planilla = Planilla::where('id', $planilla->id)->lockForUpdate()->first();
                }

                // Obtener empleados activos + empleados con movimientos en este mes
                $empleadosConMovimientos = EmpleadoMovimiento::where('periodo_mes', $periodoMes)->pluck('empleado_id')->toArray();
                $empleados = Empleado::where('estado', 'activo')
                    ->orWhereIn('id', $empleadosConMovimientos)
                    ->get();
                $idsValidos = $empleados->pluck('id')->toArray();

                // Limpiar borradores pendientes de empleados desactivados sin movimientos en este período
                PlanillaDetalle::where('planilla_id', $planilla->id)
                    ->where('estado_pago', 'pendiente')
                    ->whereNotIn('empleado_id', $idsValidos)
                    ->delete();

                foreach ($empleados as $emp) {
                    $detalle = PlanillaDetalle::where('planilla_id', $planilla->id)
                        ->where('empleado_id', $emp->id)
                        ->lockForUpdate()
                        ->first();

                    // Si ya está pagado, no tocar
                    if ($detalle && $detalle->esPagado()) {
                        continue;
                    }

                    // Calcular novedades del mes
                    $bonos = (float) EmpleadoMovimiento::where('empleado_id', $emp->id)
                        ->where('periodo_mes', $periodoMes)
                        ->where('tipo', 'bono')
                        ->sum('monto');

                    $descuentos = (float) EmpleadoMovimiento::where('empleado_id', $emp->id)
                        ->where('periodo_mes', $periodoMes)
                        ->where('tipo', 'descuento')
                        ->sum('monto');

                    $adelantos = (float) EmpleadoMovimiento::where('empleado_id', $emp->id)
                        ->where('periodo_mes', $periodoMes)
                        ->where('tipo', 'adelanto')
                        ->sum('monto');

                    $sueldoBase = (float) $emp->sueldo_base;
                    $liquidoPagable = max(0, round($sueldoBase + $bonos - $descuentos - $adelantos, 2));

                    if ($detalle) {
                        $detalle->update([
                            'sueldo_base'      => $sueldoBase,
                            'total_bonos'      => $bonos,
                            'total_descuentos' => $descuentos,
                            'total_adelantos'  => $adelantos,
                            'liquido_pagable'  => $liquidoPagable,
                        ]);
                    } else {
                        PlanillaDetalle::create([
                            'planilla_id'      => $planilla->id,
                            'empleado_id'      => $emp->id,
                            'sueldo_base'      => $sueldoBase,
                            'total_bonos'      => $bonos,
                            'total_descuentos' => $descuentos,
                            'total_adelantos'  => $adelantos,
                            'liquido_pagable'  => $liquidoPagable,
                            'estado_pago'      => 'pendiente',
                        ]);
                    }
                }

                // Recalcular totales de la cabecera
                $planilla->update([
                    'total_sueldos_base'    => round((float) $planilla->detalles()->sum('sueldo_base'), 2),
                    'total_bonos'           => round((float) $planilla->detalles()->sum('total_bonos'), 2),
                    'total_descuentos'      => round((float) $planilla->detalles()->sum('total_descuentos'), 2),
                    'total_adelantos'       => round((float) $planilla->detalles()->sum('total_adelantos'), 2),
                    'total_liquido_pagable' => round((float) $planilla->detalles()->sum('liquido_pagable'), 2),
                    'fecha_generacion'      => now(),
                ]);
            });

            return back()->with('success', "¡Planilla del período {$periodoMes} calculada y actualizada correctamente!");
        } catch (\Exception $e) {
            return back()->with('error', 'Error al generar la planilla: ' . $e->getMessage());
        }
    }

    /**
     * Registra el pago del sueldo (liquidación mensual) de un empleado.
     * REGLA DE NO DUPLICACIÓN: Solo egresa y registra en gastos el LÍQUIDO PAGABLE (si > 0).
     * Los adelantos ya fueron registrados como gastos en su respectiva fecha.
     */
    public function pagarSueldo(Request $request, $id)
    {
        $request->validate([
            'origen_pago'     => 'nullable|in:gaveta,caja_chica,banco_qr,gerencia',
            'nro_comprobante' => 'nullable|string|max:100',
            'observacion'     => 'nullable|string|max:500',
        ]);

        $liquidoPagado = 0.0;
        $nombreEmpleado = '';

        try {
            DB::transaction(function () use ($id, $request, &$liquidoPagado, &$nombreEmpleado) {
                $detalle = PlanillaDetalle::with(['empleado'])->where('id', $id)->lockForUpdate()->firstOrFail();
                $planilla = Planilla::where('id', $detalle->planilla_id)->lockForUpdate()->firstOrFail();

                if ($detalle->esPagado()) {
                    throw new \Exception('Este sueldo ya figura como pagado.');
                }

                if ($planilla->esCerrada()) {
                    throw new \Exception('La planilla está cerrada.');
                }

                $periodoMes = $planilla->periodo_mes;
                if (CierreMes::where('mes', $periodoMes)->where('estado', 'Cerrado')->exists()) {
                    throw new \Exception("No se puede pagar este sueldo porque el mes {$periodoMes} cuenta con un Cierre de Mes Oficial congelado.");
                }

                $empleado = $detalle->empleado;
                $nombreEmpleado = $empleado->nombre_completo;

                // Recalcular en vivo novedades y líquido justo antes de pagar para evitar pagos sobre borradores desactualizados
                $sueldoBase = round((float) $empleado->sueldo_base, 2);
                $bonos = round((float) EmpleadoMovimiento::where('empleado_id', $empleado->id)->where('periodo_mes', $periodoMes)->where('tipo', 'bono')->sum('monto'), 2);
                $descuentos = round((float) EmpleadoMovimiento::where('empleado_id', $empleado->id)->where('periodo_mes', $periodoMes)->where('tipo', 'descuento')->sum('monto'), 2);
                $adelantos = round((float) EmpleadoMovimiento::where('empleado_id', $empleado->id)->where('periodo_mes', $periodoMes)->where('tipo', 'adelanto')->sum('monto'), 2);
                $liquido = max(0, round($sueldoBase + $bonos - $descuentos - $adelantos, 2));
                $liquidoPagado = $liquido;

                $fecha = now();
                $gastoId = null;

                if ($liquido > 0) {
                    if (empty($request->origen_pago)) {
                        throw new \Exception('Selecciona de dónde saldrá el dinero para pagar el sueldo.');
                    }

                    $catSueldos = CategoriaGasto::firstOrCreate(
                        ['nombre' => 'Sueldos y Planilla'],
                        [
                            'icono'       => 'bi-people-fill',
                            'color'       => '#6366f1',
                            'descripcion' => 'Sueldos, adelantos y liquidación mensual de planilla de personal',
                            'activo'      => true,
                        ]
                    );

                    $descripcionGasto = "Liquidación Sueldo: {$empleado->nombre_completo} ({$periodoMes})";

                    if ($request->origen_pago === 'gaveta') {
                        $turno = ArqueoCaja::sesionActivaLocked();
                        if (!$turno) {
                            throw new \Exception('No hay turno abierto en Gaveta de Efectivo para realizar el pago. Abre turno o selecciona Caja Chica, Banco/QR o Gerencia.');
                        }
                        if ($turno->efectivo_esperado < $liquido) {
                            $sim = Configuracion::monedaSimbolo();
                            throw new \Exception("Efectivo insuficiente en Gaveta ({$sim} " . number_format($turno->efectivo_esperado, 2) . ") para pagar {$sim} " . number_format($liquido, 2) . '.');
                        }

                        $movCaja = MovimientoCaja::create([
                            'arqueo_caja_id' => $turno->id,
                            'id_usuario'     => Auth::id() ?? 1,
                            'id_venta'       => null,
                            'gasto_id'       => null,
                            'tipo'           => 'egreso_gasto',
                            'metodo_pago'    => 'Efectivo',
                            'monto'          => $liquido,
                            'motivo'         => $descripcionGasto,
                            'fecha'          => $fecha,
                        ]);

                        $turno->increment('total_egresos', $liquido);

                        $gasto = Gasto::create([
                            'fecha'                   => $fecha,
                            'categoria_gasto_id'      => $catSueldos->id,
                            'gasto_fijo_plantilla_id' => null,
                            'descripcion'             => $descripcionGasto,
                            'monto'                   => $liquido,
                            'origen_pago'             => 'gaveta',
                            'turno_caja_id'           => $turno->id,
                            'movimiento_caja_id'      => $movCaja->id,
                            'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                            'observacion'             => $request->observacion ? trim($request->observacion) : 'Pago de sueldo en efectivo desde Gaveta',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $movCaja->update(['gasto_id' => $gasto->id]);
                        $gastoId = $gasto->id;

                    } elseif ($request->origen_pago === 'caja_chica') {
                        $saldoActual = CajaChicaMovimiento::saldoActualLocked();
                        if ($saldoActual < $liquido) {
                            $sim = Configuracion::monedaSimbolo();
                            throw new \Exception("Saldo insuficiente en Caja Chica ({$sim} " . number_format($saldoActual, 2) . "). Realiza una reposición o utiliza otro medio de pago.");
                        }

                        $gasto = Gasto::create([
                            'fecha'                   => $fecha,
                            'categoria_gasto_id'      => $catSueldos->id,
                            'gasto_fijo_plantilla_id' => null,
                            'descripcion'             => $descripcionGasto,
                            'monto'                   => $liquido,
                            'origen_pago'             => 'caja_chica',
                            'turno_caja_id'           => null,
                            'movimiento_caja_id'      => null,
                            'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                            'observacion'             => $request->observacion ? trim($request->observacion) : 'Pago de sueldo desde Caja Chica',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $nuevoSaldo = round($saldoActual - $liquido, 2);
                        CajaChicaMovimiento::create([
                            'fecha'            => $fecha,
                            'tipo'             => 'gasto',
                            'monto'            => $liquido,
                            'saldo_resultante' => $nuevoSaldo,
                            'motivo'           => $descripcionGasto,
                            'gasto_id'         => $gasto->id,
                            'comprobante'      => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                            'user_id'          => Auth::id() ?? 1,
                        ]);

                        $gastoId = $gasto->id;

                    } else {
                        // banco_qr o gerencia
                        $gasto = Gasto::create([
                            'fecha'                   => $fecha,
                            'categoria_gasto_id'      => $catSueldos->id,
                            'gasto_fijo_plantilla_id' => null,
                            'descripcion'             => $descripcionGasto,
                            'monto'                   => $liquido,
                            'origen_pago'             => $request->origen_pago,
                            'turno_caja_id'           => null,
                            'movimiento_caja_id'      => null,
                            'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                            'observacion'             => $request->observacion ? trim($request->observacion) : 'Pago de sueldo',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $gastoId = $gasto->id;
                    }
                }

                // Actualizar detalle de planilla con valores recalculados y marcar como pagado
                $detalle->update([
                    'sueldo_base'      => $sueldoBase,
                    'total_bonos'      => $bonos,
                    'total_descuentos' => $descuentos,
                    'total_adelantos'  => $adelantos,
                    'liquido_pagable'  => $liquido,
                    'estado_pago'      => 'pagado',
                    'fecha_pago'       => $fecha,
                    'origen_pago'      => $liquido > 0 ? $request->origen_pago : null,
                    'gasto_id'         => $gastoId,
                    'nro_comprobante'  => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                    'observacion'      => $request->observacion ? trim($request->observacion) : ($liquido == 0 ? 'Liquidado íntegramente por adelantos/descuentos' : null),
                ]);

                // Vincular movimientos de este empleado a este detalle para bloquear modificaciones
                EmpleadoMovimiento::where('empleado_id', $empleado->id)
                    ->where('periodo_mes', $periodoMes)
                    ->update(['planilla_detalle_id' => $detalle->id]);

                // Sincronizar totales de cabecera de planilla
                $planilla->update([
                    'total_sueldos_base'    => round((float) $planilla->detalles()->sum('sueldo_base'), 2),
                    'total_bonos'           => round((float) $planilla->detalles()->sum('total_bonos'), 2),
                    'total_descuentos'      => round((float) $planilla->detalles()->sum('total_descuentos'), 2),
                    'total_adelantos'       => round((float) $planilla->detalles()->sum('total_adelantos'), 2),
                    'total_liquido_pagable' => round((float) $planilla->detalles()->sum('liquido_pagable'), 2),
                ]);
            });

            $sim = Configuracion::monedaSimbolo();
            return back()->with('success', "¡Sueldo de {$nombreEmpleado} liquidado exitosamente por {$sim} " . number_format($liquidoPagado, 2) . "!");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Cierra oficialmente la planilla del mes impidiendo futuros cambios o recálculos.
     */
    public function cerrar(Request $request, $id)
    {
        $estadoAccion = DB::transaction(function () use ($request, $id) {
            $planilla = Planilla::where('id', $id)->lockForUpdate()->firstOrFail();

            if ($planilla->esCerrada()) {
                return ['info', 'Esta planilla ya se encuentra cerrada.'];
            }

            $pendientes = $planilla->detalles()->where('estado_pago', 'pendiente')->count();
            if ($pendientes > 0 && !$request->has('forzar_cierre')) {
                return ['warning', "Aún hay {$pendientes} empleado(s) con sueldo pendiente de pago. Si deseas cerrar la planilla de todas formas, confirma el cierre forzado."];
            }

            $planilla->update([
                'estado'        => 'cerrada',
                'observaciones' => $request->observaciones ? trim($request->observaciones) : $planilla->observaciones,
            ]);

            return ['success', "¡Planilla del período {$planilla->periodo_mes} cerrada oficialmente!"];
        });

        return back()->with($estadoAccion[0], $estadoAccion[1]);
    }

    /**
     * Muestra la boleta o recibo oficial de pago de sueldo para imprimir.
     */
    public function imprimirBoleta($id)
    {
        $detalle = PlanillaDetalle::with(['planilla', 'empleado', 'gasto', 'movimientos.usuario'])->findOrFail($id);

        // Movimientos detallados del empleado en ese mes
        $movimientos = EmpleadoMovimiento::where('empleado_id', $detalle->empleado_id)
            ->where('periodo_mes', $detalle->planilla->periodo_mes)
            ->orderBy('fecha', 'asc')
            ->get();

        $adelantos = $movimientos->where('tipo', 'adelanto');
        $bonos = $movimientos->where('tipo', 'bono');
        $descuentos = $movimientos->where('tipo', 'descuento');

        $empresa = (object) [
            'nombre_comercial' => Configuracion::get('nombre_empresa', 'Distribuidora Guadalupe'),
            'nit'              => Configuracion::get('nit_empresa', ''),
            'telefono'         => Configuracion::get('telefono_empresa', ''),
            'direccion'        => Configuracion::get('direccion_empresa', ''),
            'logo'             => 'img/logo.png',
        ];
        $monedaSimbolo = Configuracion::monedaSimbolo();

        $mesesEspanol = [
            '01' => 'Enero', '02' => 'Febrero', '03' => 'Marzo', '04' => 'Abril',
            '05' => 'Mayo', '06' => 'Junio', '07' => 'Julio', '08' => 'Agosto',
            '09' => 'Septiembre', '10' => 'Octubre', '11' => 'Noviembre', '12' => 'Diciembre'
        ];
        $partes = explode('-', $detalle->planilla->periodo_mes);
        $nombreMes = $mesesEspanol[$partes[1] ?? '01'] ?? 'Mes';
        $anio = $partes[0] ?? date('Y');

        return view('rrhh.planillas.boleta', compact(
            'detalle',
            'movimientos',
            'adelantos',
            'bonos',
            'descuentos',
            'empresa',
            'monedaSimbolo',
            'nombreMes',
            'anio'
        ));
    }
}
