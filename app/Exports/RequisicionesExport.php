<?php

namespace App\Exports;

use App\Models\Requisicion;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class RequisicionesExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $filtros;

    public function __construct(array $filtros = [])
    {
        $this->filtros = $filtros;
    }

    public function collection()
    {
        $query = Requisicion::with(['area', 'proyecto', 'articulos']);

        if (!empty($this->filtros['estatus'])) {
            $query->where('estatus', $this->filtros['estatus']);
        }
        if (!empty($this->filtros['area_id'])) {
            $query->where('area_id', $this->filtros['area_id']);
        }
        if (!empty($this->filtros['proyecto_id'])) {
            $query->where('proyecto_id', $this->filtros['proyecto_id']);
        }
        if (!empty($this->filtros['fecha_inicio'])) {
            $query->whereDate('fecha_requerimiento', '>=', $this->filtros['fecha_inicio']);
        }
        if (!empty($this->filtros['fecha_fin'])) {
            $query->whereDate('fecha_requerimiento', '<=', $this->filtros['fecha_fin']);
        }
        if (!empty($this->filtros['buscar'])) {
            $buscar = $this->filtros['buscar'];
            $query->where(function ($q) use ($buscar) {
                $q->where('folio', 'LIKE', "%{$buscar}%")
                  ->orWhere('solicitante', 'LIKE', "%{$buscar}%");
            });
        }

        return $query->orderBy('id', 'desc')->get();
    }

    public function headings(): array
    {
        return [
            'Folio',
            'Fecha Requerimiento',
            'Estatus',
            'Solicitante',
            'Área',
            'Proyecto',
            'Cotizadas',
            'Observaciones',
            'Artículos',
        ];
    }

    public function map($req): array
    {
        $areaNombre = is_object($req->area)
            ? ($req->area->nombre ?? 'N/A')
            : ($req->area ?? 'N/A');

        $proyectoNombre = is_object($req->proyecto)
            ? ($req->proyecto->nombre ?? 'N/A')
            : ($req->proyecto ?? 'N/A');

        $articulos = $req->articulos->map(function ($a) {
            return "{$a->cantidad} {$a->unidad_medida} - {$a->descripcion}";
        })->implode(' | ');

        return [
            $req->folio,
            $req->fecha_requerimiento ? $req->fecha_requerimiento->format('Y-m-d') : '',
            $req->estatus,
            $req->solicitante,
            $areaNombre,
            $proyectoNombre,
            $req->cotizadas ?? 0,
            $req->observaciones ?? '',
            $articulos,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                  'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '083CAE']]],
        ];
    }
}