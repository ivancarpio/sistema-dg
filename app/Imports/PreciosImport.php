<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PreciosImport implements ToCollection, WithHeadingRow, WithMultipleSheets
{
    private Collection $rows;

    public function collection(Collection $rows): void
    {
        $this->rows = $rows;
    }

    public function filas(): Collection
    {
        return $this->rows ?? collect();
    }

    public function sheets(): array
    {
        return [0 => $this];
    }
}
