<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Exportación genérica a Excel (.xlsx) de una tabla: encabezados + filas.
 *
 *   return Excel::download(
 *       new TablaExport(['Folio', 'Fecha', 'Monto'], $filas, 'Pólizas', monedas: [2], totales: [2]),
 *       'polizas.xlsx'
 *   );
 *
 * - $monedas: índices (desde 0) de columnas con formato de moneda; sus valores deben ser numéricos.
 * - $totales: índices de columnas que se suman en una fila "Total" al final.
 */
class TablaExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle, WithColumnFormatting, WithEvents
{
    public function __construct(
        private array $encabezados,
        private array $filas,
        private string $titulo = 'Reporte',
        private array $monedas = [],
        private array $totales = [],
    ) {
        $this->filas = array_map('array_values', array_values($filas));
        if ($this->totales && $this->filas) {
            $fila = array_fill(0, count($this->encabezados), null);
            $fila[0] = 'Total';
            foreach ($this->totales as $i) {
                $fila[$i] = array_sum(array_map(fn ($f) => (float) ($f[$i] ?? 0), $this->filas));
            }
            $this->filas[] = $fila;
        }
    }

    public function array(): array
    {
        return $this->filas;
    }

    public function headings(): array
    {
        return $this->encabezados;
    }

    public function title(): string
    {
        // Excel limita el nombre de la hoja a 31 caracteres y no permite algunos símbolos.
        return mb_substr(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $this->titulo), 0, 31);
    }

    public function columnFormats(): array
    {
        $formatos = [];
        foreach ($this->monedas as $i) {
            $formatos[Coordinate::stringFromColumnIndex($i + 1)] = '"$"#,##0.00;-"$"#,##0.00';
        }
        return $formatos;
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '2378E1']],
        ]];
    }

    public function registerEvents(): array
    {
        return [AfterSheet::class => function (AfterSheet $event) {
            $sheet = $event->sheet->getDelegate();
            $sheet->freezePane('A2');
            if ($this->totales && $this->filas) {
                $ultima = count($this->filas) + 1;
                $sheet->getStyle("A{$ultima}:" . Coordinate::stringFromColumnIndex(count($this->encabezados)) . $ultima)
                    ->getFont()->setBold(true);
            }
        }];
    }
}
