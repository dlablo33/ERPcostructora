<?php

namespace App\Exports;

use App\Models\Almacen;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AlmacenesExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithStyles
{
    protected $almacenes;

    /**
     * Constructor: permite pasar una colección ya filtrada desde el controlador.
     */
    public function __construct($almacenes = null)
    {
        $this->almacenes = $almacenes;
    }

    /**
     * Si no se pasó colección, trae todos los almacenes.
     */
    public function collection()
    {
        return $this->almacenes ?: Almacen::orderBy('codigo')->get();
    }

    /**
     * Encabezados de la primera fila.
     */
    public function headings(): array
    {
        return [
            'Código',
            'Nombre',
            'Tipo',
            'Descripción',
            'Ubicación',
            'Responsable',
            'Teléfono',
            'Email',
            'Cuenta Contable',
            'Estatus',
        ];
    }

    /**
     * Mapea cada fila.
     */
    public function map($a): array
    {
        return [
            $a->codigo,
            $a->nombre,
            $a->tipo,
            $a->descripcion,
            $a->ubicacion,
            $a->responsable,
            $a->telefono,
            $a->email,
            $a->cuenta_contable,
            $a->estatus,
        ];
    }

    /**
     * Estilos del encabezado.
     */
    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '083CAE'],
                ],
                'alignment' => ['horizontal' => 'center'],
            ],
        ];
    }
}