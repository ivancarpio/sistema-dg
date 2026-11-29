<?php

namespace App\Http\Controllers;

use App\Models\ArqueoCaja;
use App\Models\CajaChicaMovimiento;
use App\Models\CierreMes;
use App\Models\Configuracion;
use App\Models\Gasto;
use App\Models\GastoFijoPlantilla;
use App\Models\MovimientoCaja;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GastoFijoController extends Controller
{
    /**
     * Guarda una nueva plantilla de gasto fijo.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nombre'               => 'required|string|min:3|max:150',
            'categoria_gasto_id'   => 'required|exists:categorias_gasto,id',
            'monto_estimado'       => 'required|numeric|min:0',
            'dia_vencimiento'      => 'required|integer|min:1|max:31',
            'origen_pago_habitual' => 'required|in:gaveta,caja_chica,banco_qr,gerencia',
            'observacion'          => 'nullable|string|max:500',
        ], [
            'nombre.required'             => 'Ingresa el nombre del servicio o gasto fijo.',
            'categoria_gasto_id.required' => 'Selecciona la categoría.',
            'dia_vencimiento.required'    => 'Ingresa el día aproximado de vencimiento (1 al 31).',
        ]);

        GastoFijoPlantilla::create([
            'nombre'               => trim($request->nombre),
            'categoria_gasto_id'   => $request->categoria_gasto_id,
            'monto_estimado'       => $request->monto_estimado,
            'dia_vencimiento'      => $request->dia_vencimiento,
            'origen_pago_habitual' => $request->origen_pago_habitual,
            'activo'               => true,
            'observacion'          => $request->observacion ? trim($request->observacion) : null,
        ]);

        return back()->with('success', '¡Plantilla de Gasto Fijo creada exitosamente!')->with('tab_activa', 'fijos');
    }

    /**
     * Actualiza una plantilla existente.
     */
    public function update(Request $request, $id)
    {
        $plantilla = GastoFijoPlantilla::findOrFail($id);

        $request->validate([
            'nombre'               => 'required|string|min:3|max:150',
            'categoria_gasto_id'   => 'required|exists:categorias_gasto,id',
            'monto_estimado'       => 'required|numeric|min:0',
            'dia_vencimiento'      => 'required|integer|min:1|max:31',
            'origen_pago_habitual' => 'required|in:gaveta,caja_chica,banco_qr,gerencia',
            'observacion'          => 'nullable|string|max:500',
        ]);

        $plantilla->update([
            'nombre'               => trim($request->nombre),
            'categoria_gasto_id'   => $request->categoria_gasto_id,
            'monto_estimado'       => $request->monto_estimado,
            'dia_vencimiento'      => $request->dia_vencimiento,
            'origen_pago_habitual' => $request->origen_pago_habitual,
            'observacion'          => $request->observacion ? trim($request->observacion) : null,
        ]);

        return back()->with('success', '¡Plantilla de Gasto Fijo actualizada con éxito!')->with('tab_activa', 'fijos');
    }

    /**
     * Activa o desactiva la plantilla.
     */
    public function toggleActivo($id)
    {
        $plantilla = GastoFijoPlantilla::findOrFail($id);
        $plantilla->activo = !$plantilla->activo;
        $plantilla->save();

        $estado = $plantilla->activo ? 'activada' : 'desactivada';
        return back()->with('success', "Plantilla '{$plantilla->nombre}' {$estado}.")->with('tab_activa', 'fijos');
    }

    /**
     * Registra el pago real de un Gasto Fijo para el mes seleccionado,
     * afectando gaveta, caja chica o banco según corresponda.
     */
    public function marcarPagado(Request $request, $id)
    {
        $request->validate([
            'fecha'           => 'required|date',
            'monto'           => 'required|numeric|min:0.01',
            'origen_pago'     => 'required|in:gaveta,caja_chica,banco_qr,gerencia',
            'nro_comprobante' => 'nullable|string|max:100',
            'observacion'     => 'nullable|string|max:500',
        ], [
            'monto.required'       => 'Ingresa el monto pagado.',
            'origen_pago.required' => 'Selecciona de dónde salió el dinero.',
        ]);

        $monto = round(floatval($request->monto), 2);
        $fecha = Carbon::parse($request->fecha);
        $periodoMes = $fecha->format('Y-m');

        if (CierreMes::where('mes', $periodoMes)->where('estado', 'Cerrado')->exists()) {
            return back()->with('error', "No se pueden registrar pagos de gastos fijos en {$periodoMes} porque cuenta con un Cierre de Mes Oficial congelado.")
                         ->withInput()->with('tab_activa', 'fijos');
        }

        $nombrePlantilla = '';

        try {
            DB::transaction(function () use ($id, $request, $monto, $fecha, &$nombrePlantilla) {
                $plantilla = GastoFijoPlantilla::where('id', $id)->lockForUpdate()->firstOrFail();
                $nombrePlantilla = $plantilla->nombre;

                if (!$plantilla->activo) {
                    throw new \Exception("La plantilla '{$plantilla->nombre}' está desactivada. Actívala antes de registrar un pago.");
                }

                // Evitar pagos duplicados en el mismo mes para la misma plantilla
                $yaPagadoMes = Gasto::where('gasto_fijo_plantilla_id', $plantilla->id)
                    ->whereYear('fecha', $fecha->year)
                    ->whereMonth('fecha', $fecha->month)
                    ->lockForUpdate()
                    ->exists();
                if ($yaPagadoMes) {
                    throw new \Exception("El gasto fijo '{$plantilla->nombre}' ya figura como pagado en " . $fecha->translatedFormat('F Y') . '.');
                }

                $descripcion = 'Gasto Fijo: ' . $plantilla->nombre . ' (' . $fecha->translatedFormat('F Y') . ')';

                if ($request->origen_pago === 'gaveta') {
                    $turno = ArqueoCaja::sesionActivaLocked();
                    if (!$turno) {
                        throw new \Exception('No hay turno abierto en Gaveta de Efectivo para registrar la salida de efectivo. Abre turno o elige otro origen (Caja Chica, Banco/QR o Gerencia).');
                    }
                    if ($turno->efectivo_esperado < $monto) {
                        $sim = Configuracion::monedaSimbolo();
                        throw new \Exception("Efectivo insuficiente en Gaveta ({$sim} " . number_format($turno->efectivo_esperado, 2) . ") para pagar {$sim} " . number_format($monto, 2) . '.');
                    }

                    // 1. Movimiento en movimientos_caja (ENUM válido: egreso_gasto)
                    $movCaja = MovimientoCaja::create([
                        'arqueo_caja_id' => $turno->id,
                        'id_usuario'     => Auth::id() ?? 1,
                        'id_venta'       => null,
                        'gasto_id'       => null,
                        'tipo'           => 'egreso_gasto',
                        'metodo_pago'    => 'Efectivo',
                        'monto'          => $monto,
                        'motivo'         => $descripcion,
                        'fecha'          => $fecha,
                    ]);

                    $turno->increment('total_egresos', $monto);

                    // 2. Gasto unificado
                    $gasto = Gasto::create([
                        'fecha'                   => $fecha,
                        'categoria_gasto_id'      => $plantilla->categoria_gasto_id,
                        'gasto_fijo_plantilla_id' => $plantilla->id,
                        'descripcion'             => $descripcion,
                        'monto'                   => $monto,
                        'origen_pago'             => 'gaveta',
                        'turno_caja_id'           => $turno->id,
                        'movimiento_caja_id'      => $movCaja->id,
                        'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                        'observacion'             => $request->observacion ? trim($request->observacion) : null,
                        'user_id'                 => Auth::id() ?? 1,
                    ]);

                    $movCaja->update(['gasto_id' => $gasto->id]);

                } elseif ($request->origen_pago === 'caja_chica') {
                    $saldoActual = CajaChicaMovimiento::saldoActualLocked();
                    if ($saldoActual < $monto) {
                        $sim = Configuracion::monedaSimbolo();
                        throw new \Exception("Saldo insuficiente en Caja Chica ({$sim} " . number_format($saldoActual, 2) . "). Realiza una reposición o paga con otro medio.");
                    }

                    $gasto = Gasto::create([
                        'fecha'                   => $fecha,
                        'categoria_gasto_id'      => $plantilla->categoria_gasto_id,
                        'gasto_fijo_plantilla_id' => $plantilla->id,
                        'descripcion'             => $descripcion,
                        'monto'                   => $monto,
                        'origen_pago'             => 'caja_chica',
                        'turno_caja_id'           => null,
                        'movimiento_caja_id'      => null,
                        'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                        'observacion'             => $request->observacion ? trim($request->observacion) : null,
                        'user_id'                 => Auth::id() ?? 1,
                    ]);

                    $nuevoSaldo = round($saldoActual - $monto, 2);
                    CajaChicaMovimiento::create([
                        'fecha'            => $fecha,
                        'tipo'             => 'gasto',
                        'monto'            => $monto,
                        'saldo_resultante' => $nuevoSaldo,
                        'motivo'           => $descripcion,
                        'gasto_id'         => $gasto->id,
                        'comprobante'      => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                        'user_id'          => Auth::id() ?? 1,
                    ]);

                } else {
                    // banco_qr o gerencia
                    Gasto::create([
                        'fecha'                   => $fecha,
                        'categoria_gasto_id'      => $plantilla->categoria_gasto_id,
                        'gasto_fijo_plantilla_id' => $plantilla->id,
                        'descripcion'             => $descripcion,
                        'monto'                   => $monto,
                        'origen_pago'             => $request->origen_pago,
                        'turno_caja_id'           => null,
                        'movimiento_caja_id'      => null,
                        'nro_comprobante'         => $request->nro_comprobante ? trim($request->nro_comprobante) : null,
                        'observacion'             => $request->observacion ? trim($request->observacion) : null,
                        'user_id'                 => Auth::id() ?? 1,
                    ]);
                }
            });

            $sim = Configuracion::monedaSimbolo();
            return back()->with('success', "¡Pago de {$nombrePlantilla} registrado correctamente por {$sim} " . number_format($monto, 2) . '!')
                         ->with('tab_activa', 'fijos');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage())->withInput()->with('tab_activa', 'fijos');
        }
    }
}
