<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RentabilidadExport implements FromView, WithTitle, WithStyles, ShouldAutoSize
{
    protected $items;
    protected $totales;
    protected $filtros;

    public function __construct($items, array $totales = [], array $filtros = [])
    {
        $this->items   = $items;
        $this->totales = $totales;
        $this->filtros = $filtros;
    }

    public function view(): View
    {
        return view('productos.rentabilidad_excel', [
            'items'   => $this->items,
            'totales' => $this->totales,
            'filtros' => $this->filtros,
            'fecha'   => now()->format('d/m/Y H:i'),
        ]);
    }

    public function title(): string
    {
        return 'Análisis de Rentabilidad';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 15, 'color' => ['rgb' => '0F172A']],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            2 => [
                'font' => ['size' => 9, 'color' => ['rgb' => '64748B']],
                'alignment' => ['horizontal' => 'left', 'vertical' => 'center'],
            ],
            4 => [
                'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E293B'], // Dark navy corporate
                ],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }
}
