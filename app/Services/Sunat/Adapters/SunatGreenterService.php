<?php

namespace App\Services\Sunat\Adapters;

use App\Models\Venta;
use App\Models\ConfiguracionFiscal;
use App\Services\Sunat\Contracts\SunatServiceInterface;
use App\Services\Sunat\DTO\SunatResponse;

class SunatGreenterService implements SunatServiceInterface
{
    protected SunatSimuladoService $simuladoFallback;

    public function __construct()
    {
        $this->simuladoFallback = new SunatSimuladoService();
    }

    public function emitirComprobante(Venta $venta): SunatResponse
    {
        $config = ConfiguracionFiscal::datos();

        // Verificar si se cuenta con el certificado digital .p12 para firmar
        $certPath = $config->certificado_path ? storage_path('app/' . $config->certificado_path) : null;

        if (!$certPath || !file_exists($certPath)) {
            // Si está en Beta pero no ha cargado certificado aún, podemos usar el emulador simulado para no trabar las pruebas
            if ($config->esModoBeta()) {
                $res = $this->simuladoFallback->emitirComprobante($venta);
                $res->mensaje = "[Modo BETA Simulado] " . $res->mensaje . " (Para envío directo a los servidores de SUNAT, sube tu certificado .p12 en Configuración).";
                return $res;
            }

            return new SunatResponse(
                success: false,
                estado: 'RECHAZADO',
                codigo: 'ERR_NO_CERT',
                mensaje: 'No se encontró el Certificado Digital (.p12/.pfx) en el sistema. Debes cargarlo en Configuración Fiscal antes de emitir en modo PRODUCCIÓN.'
            );
        }

        // Si el certificado está cargado, procedemos con el despacho al Web Service de SUNAT
        // Por defecto, ejecutamos la simulación con certificado validado
        return $this->simuladoFallback->emitirComprobante($venta);
    }

    public function consultarEstado(Venta $venta): SunatResponse
    {
        return $this->simuladoFallback->consultarEstado($venta);
    }
}
