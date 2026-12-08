<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class InventarioHistoricoExport implements FromCollection, WithHeadings, WithStyles, WithTitle, WithColumnWidths
{
    public function __construct(private Collection $movimientos)
    {
    }

    public function collection(): Collection
    {
        return $this->movimientos->map(function ($movimiento) {
            return [
                'fecha' => $movimiento->fecha,
                'producto' => $movimiento->producto?->nombre ?? 'Producto eliminado',
                'codigo' => $movimiento->producto?->codigo ?? '',
                'marca' => $movimiento->producto?->marca?->nombre ?? '',
                'tipo' => $movimiento->tipo,
                'cantidad' => $movimiento->cantidad,
                'stock_anterior' => $movimiento->stock_anterior,
                'stock_nuevo' => $movimiento->stock_nuevo,
                'costo_unitario' => $movimiento->costo_unitario,
                'costo_total' => $movimiento->costo_total,
                'proveedor' => $movimiento->proveedorRecord?->nombre ?? $movimiento->proveedor,
                'usuario' => $movimiento->usuario?->name ?? '',
                'motivo' => $movimiento->motivo,
                'comentario' => $movimiento->comentario,
            ];
        });
    }

    public function headings(): array
    {
        return ['Fecha', 'Producto', 'Código', 'Marca', 'Tipo de movimiento', 'Cantidad', 'Stock anterior', 'Stock nuevo', 'Costo unitario', 'Costo total', 'Proveedor / origen', 'Responsable', 'Motivo', 'Comentario'];
    }

    public function title(): string
    {
        return 'Histórico de Inventario';
    }

    public function columnWidths(): array
    {
        return [
            'A' => 21, 'B' => 34, 'C' => 18, 'D' => 20, 'E' => 23, 'F' => 13, 'G' => 16,
            'H' => 16, 'I' => 17, 'J' => 17, 'K' => 28, 'L' => 22, 'M' => 34, 'N' => 40,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        $ultimaFila = max(1, $sheet->getHighestRow());
        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:N{$ultimaFila}");
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->getStyle("A1:N{$ultimaFila}")->getFont()->setName('Aptos')->setSize(10)->getColor()->setRGB('1E293B');
        $sheet->getStyle("A1:N{$ultimaFila}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A1:N{$ultimaFila}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_HAIR)->getColor()->setRGB('DCE5EF');
        $sheet->getStyle('A1:N1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F766E']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        if ($ultimaFila > 1) {
            $sheet->getStyle("A2:N{$ultimaFila}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("F2:H{$ultimaFila}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("I2:J{$ultimaFila}")->getNumberFormat()->setFormatCode('#,##0.00');
            for ($fila = 3; $fila <= $ultimaFila; $fila += 2) {
                $sheet->getStyle("A{$fila}:N{$fila}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
            }
        }

        return [];
    }
}
