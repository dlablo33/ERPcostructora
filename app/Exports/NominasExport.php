<?php

namespace App\Exports;

use App\Models\Nomina;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class NominasExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $filtros;

    public function __construct(array $filtros = [])
    {
        $this->filtros = $filtros;
    }

    /**
     * Obtener la colección de nóminas a exportar
     */
    public function collection()
    {
        $query = Nomina::with('empleado');

        // Filtro por tipo de período
        if (!empty($this->filtros['periodo_tipo'])) {
            $query->where('periodo_tipo', $this->filtros['periodo_tipo']);
        }

        // Filtro por estatus
        if (!empty($this->filtros['estatus'])) {
            $query->where('estatus', $this->filtros['estatus']);
        }

        // Filtro por rango de fechas
        if (!empty($this->filtros['fecha_inicio'])) {
            $query->where('periodo_inicio', '>=', $this->filtros['fecha_inicio']);
        }
        if (!empty($this->filtros['fecha_fin'])) {
            $query->where('periodo_fin', '<=', $this->filtros['fecha_fin']);
        }

        // Filtro por búsqueda
        if (!empty($this->filtros['search'])) {
            $search = $this->filtros['search'];
            $query->where(function($q) use ($search) {
                $q->where('folio', 'like', "%{$search}%")
                  ->orWhere('empleado_nombre', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('periodo_inicio', 'desc')->get();
    }

    /**
     * Encabezados de las columnas
     */
    public function headings(): array
    {
        return [
            'Folio',
            'Empleado',
            'Puesto',
            'Periodicidad',
            'Inicio',
            'Fin',
            'Días',
            'Sueldo Diario',
            'Sueldo Base',
            'Bono Asistencia',
            'Bono Productividad',
            'Bono Administrativo',
            'Total Percepciones',
            'ISR',
            'IMSS',
            'INFONAVIT',
            'Pensión Alimenticia',
            'FONACOT',
            'Total Deducciones',
            'Neto a Pagar',
            'Estatus',
            'Fecha Pago',
        ];
    }

    /**
     * Mapear cada fila
     */
    public function map($nomina): array
    {
        return [
            $nomina->folio,
            $nomina->empleado_nombre,
            $nomina->puesto ?? 'Sin puesto',
            ucfirst($nomina->periodo_tipo),
            $nomina->periodo_inicio ? \Carbon\Carbon::parse($nomina->periodo_inicio)->format('d/m/Y') : '',
            $nomina->periodo_fin ? \Carbon\Carbon::parse($nomina->periodo_fin)->format('d/m/Y') : '',
            $nomina->dias_trabajados ?? 0,
            number_format($nomina->sueldo_diario ?? 0, 2),
            number_format($nomina->sueldo_base ?? 0, 2),
            number_format($nomina->bono_asistencia ?? 0, 2),
            number_format($nomina->bono_productividad ?? 0, 2),
            number_format($nomina->bono_administrativo ?? 0, 2),
            number_format($nomina->total_percepciones ?? 0, 2),
            number_format($nomina->isr ?? 0, 2),
            number_format($nomina->imss ?? 0, 2),
            number_format($nomina->infonavit ?? 0, 2),
            number_format($nomina->pension_alimenticia ?? 0, 2),
            number_format($nomina->fonacot ?? 0, 2),
            number_format($nomina->total_deducciones ?? 0, 2),
            number_format($nomina->neto_pagar ?? 0, 2),
            $nomina->estatus,
            $nomina->fecha_pago ? \Carbon\Carbon::parse($nomina->fecha_pago)->format('d/m/Y') : '',
        ];
    }

    /**
     * Estilos del Excel
     */
    public function styles(Worksheet $sheet)
    {
        return [
            // Fila 1 (encabezados): negrita, fondo azul, texto blanco
            1 => [
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                    'size' => 12,
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '083CAE'],
                ],
                'alignment' => [
                    'horizontal' => 'center',
                    'vertical' => 'center',
                ],
            ],
        ];
    }
}