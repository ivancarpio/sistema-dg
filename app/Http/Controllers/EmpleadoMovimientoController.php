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

class EmpleadoMovimientoController extends Controller
{
    /**
     * Listado filtrable de novedades y movimientos de personal (Adelantos, Bonos, Descuentos).
     */
    public function index(Request $request)
    {
        $periodo = $request->input('periodo', Carbon::now()->format('Y-m'));
        $empleadoId = $request->input('empleado_id', 'todos');
        $tipo = $request->input('tipo', 'todos');

        $query = EmpleadoMovimiento::with(['empleado', 'usuario', 'gasto', 'planillaDetalle.planilla'])
            ->where('periodo_mes', $periodo)
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc');

        if ($empleadoId !== 'todos' && !empty($empleadoId)) {
            $query->where('empleado_id', $empleadoId);
        }

        if ($tipo !== 'todos' && in_array($tipo, ['adelanto', 'bono', 'descuento'])) {
            $query->where('tipo', $tipo);
        }

        $movimientos = $query->paginate(20)->withQueryString();

        // KPIs del período filtrado
        $baseQuery = EmpleadoMovimiento::where('periodo_mes', $periodo);
        if ($empleadoId !== 'todos' && !empty($empleadoId)) {
            $baseQuery->where('empleado_id', $empleadoId);
        }

        $totalAdelantos  = (float) (clone $baseQuery)->where('tipo', 'adelanto')->sum('monto');
        $totalBonos      = (float) (clone $baseQuery)->where('tipo', 'bono')->sum('monto');
        $totalDescuentos = (float) (clone $baseQuery)->where('tipo', 'descuento')->sum('monto');
        $conteoTotal     = (clone $baseQuery)->count();

        $empleados = Empleado::activos()->orderBy('nombre_completo', 'asc')->get();
        $monedaSimbolo = Configuracion::monedaSimbolo();

        // Verificar si la planilla del mes está cerrada
        $planillaCerrada = Planilla::where('periodo_mes', $periodo)->where('estado', 'cerrada')->exists();

        return view('rrhh.movimientos.index', compact(
            'movimientos',
            'periodo',
            'empleadoId',
            'tipo',
            'totalAdelantos',
            'totalBonos',
            'totalDescuentos',
            'conteoTotal',
            'empleados',
            'monedaSimbolo',
            'planillaCerrada'
        ));
    }

    /**
     * Registra un nuevo movimiento.
     * Si es Adelanto: descuenta dinero real de la fuente elegida y crea un registro unificado en gastos.
     * Si es Bono o Descuento: solo se registra la novedad para el cálculo de la planilla mensual.
     */
    public function store(Request $request)
    {
        $request->validate([
            'empleado_id' => 'required|exists:empleados,id',
            'tipo'        => 'required|in:adelanto,bono,descuento',
            'fecha'       => 'required|date',
            'monto'       => 'required|numeric|min:0.01',
            'motivo'      => 'required|string|min:3|max:255',
            'origen_pago' => 'nullable|required_if:tipo,adelanto|in:gaveta,caja_chica,banco_qr,gerencia',
        ], [
            'empleado_id.required'       => 'Selecciona el empleado.',
            'tipo.required'              => 'Selecciona el tipo de movimiento.',
            'monto.required'             => 'Ingresa el monto del movimiento.',
            'motivo.required'            => 'Describe el motivo o concepto del movimiento.',
            'origen_pago.required_if'    => 'Debes indicar el canal de egreso para el adelanto de efectivo.',
        ]);

        $fecha = Carbon::parse($request->fecha);
        $periodoMes = $fecha->format('Y-m');
        $empleado = Empleado::findOrFail($request->empleado_id);
        $monto = round(floatval($request->monto), 2);
        $tipo = $request->tipo;

        // Validar que el mes no tenga un Cierre de Mes Oficial congelado
        if (CierreMes::where('mes', $periodoMes)->where('estado', 'Cerrado')->exists()) {
            return back()->with('error', "No se pueden registrar movimientos en {$periodoMes} porque cuenta con un Cierre de Mes Oficial congelado.")->withInput();
        }

        // Validar que la planilla de este mes no esté cerrada
        $planillaMes = Planilla::where('periodo_mes', $periodoMes)->first();
        if ($planillaMes && $planillaMes->esCerrada()) {
            return back()->with('error', "La planilla del período {$periodoMes} ya se encuentra cerrada. No es posible agregar nuevos movimientos a dicho mes.")->withInput();
        }

        // Validar que el empleado no tenga su sueldo ya liquidado y pagado en este mes
        if ($planillaMes) {
            $detallePagado = PlanillaDetalle::where('planilla_id', $planillaMes->id)
                ->where('empleado_id', $empleado->id)
                ->where('estado_pago', 'pagado')
                ->first();

            if ($detallePagado) {
                return back()->with('error', "El empleado {$empleado->nombre_completo} ya tiene su planilla liquidada y pagada para el mes {$periodoMes}. No se pueden registrar más movimientos.")->withInput();
            }
        }

        try {
            DB::transaction(function () use ($request, $empleado, $fecha, $periodoMes, $monto, $tipo) {
                $gastoId = null;

                if ($tipo === 'adelanto') {
                    // Obtener o asegurar la categoría "Sueldos y Planilla"
                    $catSueldos = CategoriaGasto::firstOrCreate(
                        ['nombre' => 'Sueldos y Planilla'],
                        [
                            'icono'       => 'bi-people-fill',
                            'color'       => '#6366f1',
                            'descripcion' => 'Sueldos, adelantos y liquidación mensual de planilla de personal',
                            'activo'      => true,
                        ]
                    );

                    $descripcionGasto = "Adelanto de Sueldo: {$empleado->nombre_completo} ({$periodoMes}) - " . trim($request->motivo);

                    if ($request->origen_pago === 'gaveta') {
                        $turno = ArqueoCaja::sesionActivaLocked();
                        if (!$turno) {
                            throw new \Exception('No hay turno abierto en Gaveta de Efectivo para registrar la salida del adelanto. Abre turno o selecciona Caja Chica, Banco/QR o Gerencia.');
                        }
                        if ($turno->efectivo_esperado < $monto) {
                            $sim = Configuracion::monedaSimbolo();
                            throw new \Exception("Efectivo insuficiente en Gaveta ({$sim} " . number_format($turno->efectivo_esperado, 2) . ") para entregar este adelanto de {$sim} " . number_format($monto, 2) . '.');
                        }

                        // Movimiento en movimientos_caja (ENUM válido: egreso_gasto)
                        $movCaja = MovimientoCaja::create([
                            'arqueo_caja_id' => $turno->id,
                            'id_usuario'     => Auth::id() ?? 1,
                            'id_venta'       => null,
                            'gasto_id'       => null,
                            'tipo'           => 'egreso_gasto',
                            'metodo_pago'    => 'Efectivo',
                            'monto'          => $monto,
                            'motivo'         => $descripcionGasto,
                            'fecha'          => $fecha,
                        ]);

                        $turno->increment('total_egresos', $monto);

                        // Registro de Gasto unificado
                        $gasto = Gasto::create([
                            'fecha'                   => $fecha,
                            'categoria_gasto_id'      => $catSueldos->id,
                            'gasto_fijo_plantilla_id' => null,
                            'descripcion'             => $descripcionGasto,
                            'monto'                   => $monto,
                            'origen_pago'             => 'gaveta',
                            'turno_caja_id'           => $turno->id,
                            'movimiento_caja_id'      => $movCaja->id,
                            'nro_comprobante'         => null,
                            'observacion'             => 'Registrado desde Módulo de RRHH (Adelanto)',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $movCaja->update(['gasto_id' => $gasto->id]);
                        $gastoId = $gasto->id;

                    } elseif ($request->origen_pago === 'caja_chica') {
                        $saldoActual = CajaChicaMovimiento::saldoActualLocked();
                        if ($saldoActual < $monto) {
                            $sim = Configuracion::monedaSimbolo();
                            throw new \Exception("Saldo insuficiente en Caja Chica ({$sim} " . number_format($saldoActual, 2) . "). Realiza una reposición o utiliza otro canal de egreso.");
                        }

                        $gasto = Gasto::create([
                            'fecha'                   => $fecha,
                            'categoria_gasto_id'      => $catSueldos->id,
                            'gasto_fijo_plantilla_id' => null,
                            'descripcion'             => $descripcionGasto,
                            'monto'                   => $monto,
                            'origen_pago'             => 'caja_chica',
                            'turno_caja_id'           => null,
                            'movimiento_caja_id'      => null,
                            'nro_comprobante'         => null,
                            'observacion'             => 'Registrado desde Módulo de RRHH (Adelanto)',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $nuevoSaldo = round($saldoActual - $monto, 2);
                        CajaChicaMovimiento::create([
                            'fecha'            => $fecha,
                            'tipo'             => 'gasto',
                            'monto'            => $monto,
                            'saldo_resultante' => $nuevoSaldo,
                            'motivo'           => $descripcionGasto,
                            'gasto_id'         => $gasto->id,
                            'comprobante'      => null,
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
                            'monto'                   => $monto,
                            'origen_pago'             => $request->origen_pago,
                            'turno_caja_id'           => null,
                            'movimiento_caja_id'      => null,
                            'nro_comprobante'         => null,
                            'observacion'             => 'Registrado desde Módulo de RRHH (Adelanto)',
                            'user_id'                 => Auth::id() ?? 1,
                        ]);

                        $gastoId = $gasto->id;
                    }
                }

                // Guardar el registro de movimiento
                EmpleadoMovimiento::create([
                    'empleado_id'         => $empleado->id,
                    'fecha'               => $fecha,
                    'periodo_mes'         => $periodoMes,
                    'tipo'                => $tipo,
                    'monto'               => $monto,
                    'motivo'              => trim($request->motivo),
                    'origen_pago'         => $tipo === 'adelanto' ? $request->origen_pago : null,
                    'gasto_id'            => $gastoId,
                    'planilla_detalle_id' => null,
                    'user_id'             => Auth::id() ?? 1,
                ]);
            });

            $sim = Configuracion::monedaSimbolo();
            $labelTipo = ucfirst($tipo);
            return back()->with('success', "¡{$labelTipo} de {$sim} " . number_format($monto, 2) . " para {$empleado->nombre_completo} registrado exitosamente!");
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Elimina un movimiento registrado.
     * Si era un adelanto, revierte la salida de dinero y el gasto contable.
     */
    public function destroy($id)
    {
        $movimiento = EmpleadoMovimiento::findOrFail($id);

        if ($movimiento->estaLiquidado()) {
            return back()->with('error', 'No se puede eliminar este movimiento porque ya ha sido liquidado en una planilla pagada o cerrada.');
        }

        $planillaMes = Planilla::where('periodo_mes', $movimiento->periodo_mes)->first();
        if ($planillaMes && $planillaMes->esCerrada()) {
            return back()->with('error', "La planilla del período {$movimiento->periodo_mes} está cerrada. No se pueden eliminar movimientos.");
        }

        if (CierreMes::where('mes', $movimiento->periodo_mes)->where('estado', 'Cerrado')->exists()) {
            return back()->with('error', "No se puede eliminar este movimiento porque el mes {$movimiento->periodo_mes} cuenta con un Cierre de Mes Oficial congelado.");
        }

        try {
            DB::transaction(function () use ($movimiento) {
                if ($movimiento->tipo === 'adelanto' && $movimiento->gasto_id) {
                    $gasto = Gasto::find($movimiento->gasto_id);
                    if ($gasto) {
                        if ($gasto->origen_pago === 'gaveta' && $gasto->turno_caja_id) {
                            $turno = ArqueoCaja::where('id', $gasto->turno_caja_id)->lockForUpdate()->first();
                            if ($turno && $turno->estado === 'cerrado') {
                                throw new \Exception("No se puede eliminar este adelanto porque salió del Turno de Caja #{$turno->id}, el cual ya fue cerrado.");
                            }
                            if ($gasto->movimiento_caja_id) {
                                $movCaja = MovimientoCaja::find($gasto->movimiento_caja_id);
                                if ($movCaja) {
                                    if ($turno && $turno->estado === 'abierto') {
                                        $turno->decrement('total_egresos', $movCaja->monto);
                                    }
                                    $movCaja->delete();
                                }
                            }
                        } elseif ($gasto->origen_pago === 'caja_chica') {
                            $saldoPrevio = CajaChicaMovimiento::saldoActualLocked();
                            $nuevoSaldo = round($saldoPrevio + floatval($gasto->monto), 2);

                            CajaChicaMovimiento::create([
                                'fecha'            => now(),
                                'tipo'             => 'reversion_gasto',
                                'monto'            => $gasto->monto,
                                'saldo_resultante' => $nuevoSaldo,
                                'motivo'           => "Reversión por anulación de adelanto RRHH (#{$gasto->id}): {$gasto->descripcion}",
                                'gasto_id'         => $gasto->id,
                                'comprobante'      => $gasto->nro_comprobante,
                                'user_id'          => Auth::id() ?? 1,
                            ]);
                        }
                        $gasto->delete();
                    }
                }

                $movimiento->delete();
            });

            return back()->with('success', 'Movimiento eliminado y saldo revertido correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', 'Error al eliminar el movimiento: ' . $e->getMessage());
        }
    }
}
