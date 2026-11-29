<?php

namespace App\Services\Sunat\Contracts;

use App\Models\Venta;
use App\Services\Sunat\DTO\SunatResponse;

interface SunatServiceInterface
{
    /**
     * Emite un comprobante electrónico a SUNAT o simulación.
     */
    public function emitirComprobante(Venta $venta): SunatResponse;

    /**
     * Consulta el estado de un comprobante ante SUNAT.
     */
    public function consultarEstado(Venta $venta): SunatResponse;
}
