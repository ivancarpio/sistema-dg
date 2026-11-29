<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FlujoComprasExport implements FromView, WithTitle, WithStyles, ShouldAutoSize
{
    protected $movimientos;
    protected $totales;
    protected $filtros;

    public function __construct($movimientos, array $totales = [], array $filtros = [])
    {
        $this->movimientos = $movimientos;
        $this->totales     = $totales;
        $this->filtros     = $filtros;
    }

    public function view(): View
    {
        return view('productos.flujo_compras_excel', [
            'movimientos' => $this->movimientos,
            'totales'     => $this->totales,
            'filtros'     => $this->filtros,
            'fecha'       => now()->format('d/m/Y H:i'),
        ]);
    }

    public function title(): string
    {
        return 'Flujo de Compras e Inversión';
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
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
                    'startColor' => ['rgb' => '0F766E'], // Teal corporate color
                ],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
            ],
        ];
    }
}
