<?php

namespace App\Services;

use App\Models\TipoCambio;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TipoCambioService
{
    const API_URL = 'https://odoo.ragnarcapital.pe/v1/api/ragnar/exchange';
    private const API_HISTORICO_URL = 'https://odoo.ragnarcapital.pe/api/v1/cambio-historico/publico/series';

    public function actual(string $origen = 'BOB', string $destino = 'PEN'): TipoCambio
    {
        return TipoCambio::ultimo($origen, $destino) ?? new TipoCambio([
            'moneda_origen' => $origen,
            'moneda_destino' => $destino,
            'tasa_venta' => 3.6000,
            'tasa_compra' => 3.3700,
            'fuente' => 'contingencia',
        ]);
    }

    public function estaVerificado(TipoCambio $registro): bool
    {
        return $registro->fuente === 'ragnar_api'
            && (float) $registro->tasa_compra > 0
            && $registro->consultado_en?->gte(now()->subMinutes(2))
            && !Cache::has($this->clave($registro->moneda_origen, $registro->moneda_destino) . ':fallo');
    }

    public function actualizarDesdeApi(?int $userId = null, string $origen = 'BOB', string $destino = 'PEN'): ?TipoCambio
    {
        $clave = $this->clave($origen, $destino);

        try {
            return Cache::lock($clave, 30)->block(10, function () use ($clave, $origen, $destino, $userId) {
                $usarHistorico = $origen === 'BOB' && $destino === 'PEN';
                if ($usarHistorico) {
                    [$venta, $compra] = $this->consultarHistorico($origen, $destino);
                    $observacion = 'Sincronización con el histórico publicado de Ragnar Capital';
                } else {
                    $venta = $this->consultarFactor('venta', $origen, $destino);
                    $compra = $venta === null ? null : $this->consultarFactor('compra', $destino, $origen);
                    $observacion = 'Sincronización con Ragnar Capital';
                }

                if ($venta === null || $compra === null) {
                    Cache::put($clave . ':fallo', true, now()->addMinutes(2));

                    return null;
                }

                $ahora = now();
                $ultimo = TipoCambio::ultimo($origen, $destino);

                if ($ultimo?->fuente === 'ragnar_api'
                    && $ultimo->consultado_en?->isSameDay($ahora)
                    && $ultimo->observacion === $observacion
                    && (float) $ultimo->tasa_venta === $venta
                    && (float) $ultimo->tasa_compra === $compra) {
                    $ultimo->update(['consultado_en' => $ahora]);
                    $registro = $ultimo;
                } else {
                    $registro = TipoCambio::create([
                        'moneda_origen' => $origen,
                        'moneda_destino' => $destino,
                        'tasa_venta' => $venta,
                        'tasa_compra' => $compra,
                        'fuente' => 'ragnar_api',
                        'consultado_en' => $ahora,
                        'user_id' => $userId,
                        'observacion' => $observacion,
                    ]);
                }

                Cache::forget($clave . ':fallo');

                return $registro;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    private function consultarHistorico(string $origen, string $destino): array
    {
        try {
            $respuesta = Http::asJson()->acceptJson()
                ->connectTimeout(2)
                ->timeout(4)
                ->post(self::API_HISTORICO_URL, [
                    'jsonrpc' => '2.0',
                    'id' => 'historico',
                    'params' => [
                        'moneda_origen' => $origen,
                        'moneda_destino' => $destino,
                        'pais_destino' => 'Perú',
                    ],
                ]);

            $venta = $this->validarFactor($respuesta->json('result.ultimo.venta'));
            $compra = $this->validarFactor($respuesta->json('result.ultimo.compra'));
            if ($respuesta->successful() && $respuesta->json('result.success') === true
                && $venta !== null && $compra !== null) {
                return [$venta, $compra];
            }

            Log::warning('El histórico de Ragnar no devolvió ambas tasas válidas.', ['http' => $respuesta->status()]);
        } catch (ConnectionException $e) {
            Log::warning('No se pudo consultar el histórico de Ragnar.', ['error' => $e->getMessage()]);
        }

        return [null, null];
    }

    private function consultarFactor(string $operacion, string $origen, string $destino): ?float
    {
        try {
            $respuesta = Http::asJson()->acceptJson()
                ->connectTimeout(2)
                ->timeout(4)
                ->post(self::API_URL, [
                    'jsonrpc' => '2.0',
                    'id' => $operacion,
                    'params' => [
                        'tipo_cambio' => $operacion,
                        'monto' => 1,
                        'moneda_origen' => $origen,
                        'moneda_destino' => $destino,
                        'pais_destino' => 'Perú',
                    ],
                ]);

            $tasa = $this->validarFactor($respuesta->json('result.factor_cambio'));
            if ($respuesta->successful() && $respuesta->json('result.estado') && $tasa !== null) {
                return $tasa;
            }

            Log::warning('Ragnar no devolvió una tasa válida.', ['operacion' => $operacion, 'http' => $respuesta->status()]);
        } catch (ConnectionException $e) {
            Log::warning('No se pudo conectar con Ragnar.', ['operacion' => $operacion, 'error' => $e->getMessage()]);
        }

        return null;
    }

    private function validarFactor(mixed $factor): ?float
    {
        if (!is_numeric($factor)) {
            return null;
        }

        $tasa = round((float) $factor, 4);

        return is_finite($tasa) && $tasa > 0 && $tasa <= 999999 ? $tasa : null;
    }

    private function clave(string $origen, string $destino): string
    {
        return 'tipo-cambio:ragnar:' . $origen . ':' . $destino;
    }

    /**
     * Convierte de Soles (PEN) a Bolivianos (BOB)
     * Ej: S/ 100.00 con factor 3.60 -> Bs. 360.00
     */
    public function convertirPenABob(float $montoPen, string $tipo = 'venta', ?TipoCambio $actual = null): float
    {
        $actual ??= $this->actual();
        $tasa = ($tipo === 'compra' && $actual->tasa_compra) ? (float)$actual->tasa_compra : (float)$actual->tasa_venta;

        return round($montoPen * $tasa, 2);
    }

    /**
     * Convierte de Bolivianos (BOB) a Soles (PEN)
     * Ej: Bs. 360.00 con factor 3.60 -> S/ 100.00
     */
    public function convertirBobAPen(float $montoBob, string $tipo = 'venta', ?TipoCambio $actual = null): float
    {
        $actual ??= $this->actual();
        $tasa = ($tipo === 'compra' && $actual->tasa_compra) ? (float)$actual->tasa_compra : (float)$actual->tasa_venta;

        if ($tasa <= 0) {
            return 0.00;
        }

        return round($montoBob / $tasa, 2);
    }
}
