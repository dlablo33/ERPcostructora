<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Carbon\Carbon;

class ListaAsistenciaExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $listas;

    public function __construct($listas)
    {
        $this->listas = $listas;
    }

    public function collection()
    {
        return $this->listas;
    }

    public function headings(): array
    {
        return [
            'Folio',
            'Fecha',
            'Día',
            'Total',
            'Presentes',
            'Retardos',
            'Ausentes',
            'Justificados',
            'Cerrada',
        ];
    }

    public function map($lista): array
    {
        
        $fecha = Carbon::parse($lista->fecha)->locale('es');

        return [
            $lista->folio,
            $fecha->format('d/m/Y'),                                  
            ucfirst($fecha->translatedFormat('l')),                    
            $lista->total_empleados,
            $lista->presentes,
            $lista->retardos,
            $lista->ausentes,
            $lista->justificados,
            $lista->cerrada ? 'Sí' : 'No',
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => 'solid',
                    'startColor' => ['rgb' => '083CAE'],
                ],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }
}