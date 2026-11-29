<?php

namespace App\Services\Sunat;

use App\Models\ConfiguracionFiscal;
use App\Services\Sunat\Contracts\SunatServiceInterface;
use App\Services\Sunat\Adapters\SunatSimuladoService;
use App\Services\Sunat\Adapters\SunatGreenterService;

class SunatManager
{
    /**
     * Resuelve el servicio activo de SUNAT según el entorno configurado.
     */
    public static function obtenerServicio(): SunatServiceInterface
    {
        $config = ConfiguracionFiscal::datos();

        if ($config->esModoSimulado()) {
            return new SunatSimuladoService();
        }

        return new SunatGreenterService();
    }
}
