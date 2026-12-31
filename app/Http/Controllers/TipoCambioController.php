<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\TipoCambio;
use App\Services\TipoCambioService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TipoCambioController extends Controller
{
    protected TipoCambioService $tipoCambioService;

    public function __construct(TipoCambioService $tipoCambioService)
    {
        $this->tipoCambioService = $tipoCambioService;
    }

    /**
     * Devuelve la tasa actual en JSON
     */
    public function actual(): JsonResponse
    {
        return response()->json($this->datosTasa($this->tipoCambioService->actual()))
            ->header('Cache-Control', 'no-store');
    }

    /**
     * Fuerza la sincronización con la API de Ragnar Capital
     */
    public function actualizarAjax(Request $request): JsonResponse
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return response()->json([
                'success' => false,
                'message' => 'La modalidad de Perú / Tipo de cambio está deshabilitada en Configuración.',
            ], 403);
        }

        try {
            $registro = $this->tipoCambioService->actualizarDesdeApi(auth()->id());

            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se pudo sincronizar con Ragnar Capital. Se mantiene la última cotización guardada.',
                ], 503);
            }

            return response()->json($this->datosTasa($registro));
        } catch (\Throwable $e) {
            Log::error("Error actualizando tipo de cambio via AJAX: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'No se pudo consultar a Ragnar. Se conserva el último valor disponible.',
            ], 503);
        }
    }

    private function datosTasa(TipoCambio $registro): array
    {
        return [
            'success' => true,
            'tasa_venta' => (float) $registro->tasa_venta,
            'tasa_compra' => (float) $registro->tasa_compra,
            'consultado_en' => $registro->consultado_en?->format('d/m/Y H:i:s'),
            'hace_cuanto' => $registro->consultado_en?->diffForHumans(),
            'timestamp' => $registro->consultado_en?->timestamp ?? 0,
            'id' => $registro->id ?? 0,
            'fuente' => $registro->fuente,
            'verificada' => $this->tipoCambioService->estaVerificado($registro),
        ];
    }

    /**
     * Convierte montos en tiempo real entre Soles y Bolivianos
     */
    public function convertirAjax(Request $request): JsonResponse
    {
        if (!Configuracion::modalidadPeruActiva()) {
            return response()->json([
                'success' => false,
                'message' => 'La modalidad de Perú / Tipo de cambio está deshabilitada en Configuración.',
            ], 403);
        }

        $request->validate([
            'monto' => 'required|numeric|min:0',
            'direccion' => 'required|in:pen_a_bob,bob_a_pen',
            'tipo' => 'nullable|in:venta,compra',
        ]);

        $monto = (float)$request->input('monto');
        $direccion = $request->input('direccion');
        $tipo = $request->input('tipo', 'venta');
        $actual = $this->tipoCambioService->actual();

        if ($direccion === 'pen_a_bob') {
            $resultado = $this->tipoCambioService->convertirPenABob($monto, $tipo, $actual);
        } else {
            $resultado = $this->tipoCambioService->convertirBobAPen($monto, $tipo, $actual);
        }

        return response()->json([
            'success' => true,
            'monto_origen' => $monto,
            'monto_convertido' => $resultado,
            'tasa_aplicada' => (float) ($tipo === 'compra' && $actual->tasa_compra ? $actual->tasa_compra : $actual->tasa_venta),
            'tipo' => $tipo,
            'direccion' => $direccion,
        ]);
    }
}
