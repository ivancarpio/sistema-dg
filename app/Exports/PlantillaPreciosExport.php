<?php

namespace App\Exports;

use App\Models\Producto;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PlantillaPreciosExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithStyles, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison
{
    public function collection(): Enumerable
    {
        return Producto::orderBy('nombre')->orderBy('id')->get();
    }

    public function headings(): array
    {
        return ['codigo', 'producto', 'precio_venta', 'precio_cliente', 'precio_venta_secundario', 'precio_cliente_secundario'];
    }

    public function map($producto): array
    {
        return [$producto->codigo, $producto->nombre, $producto->precio_venta, $producto->precio_cliente, $producto->precio_venta_secundario, $producto->precio_cliente_secundario];
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->freezePane('C2');
        $sheet->setAutoFilter('A1:F'.$sheet->getHighestRow());
        return [1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '0F766E']]]];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (in_array($cell->getColumn(), ['A', 'B'], true)) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function columnWidths(): array
    {
        return ['A' => 20, 'B' => 44, 'C' => 19, 'D' => 19, 'E' => 28, 'F' => 29];
    }
}
