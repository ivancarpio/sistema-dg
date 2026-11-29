<?php

namespace App\Services\Sunat\DTO;

class SunatResponse
{
    public function __construct(
        public bool $success,
        public string $estado, // ACEPTADO, RECHAZADO, EXCEPCION
        public string $codigo,
        public string $mensaje,
        public ?string $hash = null,
        public ?string $qr_data = null,
        public ?string $xml_path = null,
        public ?string $cdr_path = null,
        public array $observaciones = []
    ) {}

    public function esAceptado(): bool
    {
        return $this->estado === 'ACEPTADO';
    }

    public function esRechazado(): bool
    {
        return $this->estado === 'RECHAZADO';
    }
}
