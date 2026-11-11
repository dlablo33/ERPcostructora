<?php

namespace App\Exports;

use App\Models\Asistencia;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;

class AsistenciaExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize, WithTitle
{
    protected ?string $fechaInicio;
    protected ?string $fechaFin;
    protected ?string $estatus;
    protected ?string $buscar;

    public function __construct(
        ?string $fechaInicio = null,
        ?string $fechaFin = null,
        ?string $estatus = null,
        ?string $buscar = null
    ) {
        $this->fechaInicio = $fechaInicio;
        $this->fechaFin    = $fechaFin;
        $this->estatus     = $estatus;
        $this->buscar      = $buscar;
    }

    /**
     * Consulta con los mismos filtros que la vista
     */
    public function collection()
    {
        $query = Asistencia::with(['empleado', 'registrador']);

        if ($this->fechaInicio) {
            $query->whereDate('fecha', '>=', $this->fechaInicio);
        }
        if ($this->fechaFin) {
            $query->whereDate('fecha', '<=', $this->fechaFin);
        }
        if ($this->estatus) {
            $query->where('estatus', $this->estatus);
        }
        if ($this->buscar) {
            $b = $this->buscar;
            $query->where(function ($q) use ($b) {
                $q->where('folio', 'LIKE', "%{$b}%")
                  ->orWhereHas('empleado', function ($s) use ($b) {
                      $s->where('nombre', 'LIKE', "%{$b}%")
                        ->orWhere('apellido_paterno', 'LIKE', "%{$b}%")
                        ->orWhere('apellido_materno', 'LIKE', "%{$b}%");
                  });
            });
        }

        return $query->orderBy('fecha', 'desc')->orderBy('id', 'desc')->get();
    }

    /**
     * Encabezados de columna
     */
    public function headings(): array
    {
        return [
            'Folio',
            'Empleado',
            'Fecha',
            'Hora Entrada',
            'Hora Salida',
            'Observaciones',
            'Estatus',
            'Registrado por',
        ];
    }

    /**
     * Mapeo de cada fila
     */
    public function map($a): array
    {
        $fecha = '-';
        if ($a->fecha) {
            $ts = strtotime((string) $a->fecha);
            if ($ts) {
                $fecha = date('d/m/Y', $ts);
            }
        }

        return [
            $a->folio ?? '-',
            $a->nombre_persona ?? '-',
            $fecha,
            $a->hora_entrada ?? '-',
            $a->hora_salida ?? '-',
            $a->observaciones ?? '-',
            $a->estatus ?? '-',
            $a->registrador->name ?? '-',
        ];
    }

    /**
     * Título de la hoja
     */
    public function title(): string
    {
        return 'Asistencias';
    }

    /**
     * Estilos de la hoja
     */
    public function styles(Worksheet $sheet)
    {
        $ultimaFila = $sheet->getHighestRow();
        $ultimaCol  = $sheet->getHighestColumn();

        // Encabezado: fondo azul institucional, texto blanco, negrita, centrado
        $sheet->getStyle('A1:' . $ultimaCol . '1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '083CAE'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'FFFFFF'],
                ],
            ],
        ]);

        // Altura del encabezado
        $sheet->getRowDimension(1)->setRowHeight(22);

        // Estilos por fila (colores según estatus)
        if ($ultimaFila > 1) {
            for ($fila = 2; $fila <= $ultimaFila; $fila++) {
                $estatus = (string) $sheet->getCell('G' . $fila)->getValue();
                $color   = null;

                switch ($estatus) {
                    case 'Activo':      $color = 'D4EDDA'; break; // verde claro
                    case 'Pendiente':   $color = 'FFF3CD'; break; // amarillo claro
                    case 'Justificado': $color = 'D1ECF1'; break; // azul claro
                    case 'Falta':       $color = 'F8D7DA'; break; // rojo claro
                    case 'Retardo':     $color = 'FFE5B4'; break; // naranja claro
                }

                if ($color) {
                    $sheet->getStyle('G' . $fila)->applyFromArray([
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => $color],
                        ],
                        'font' => ['bold' => true],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                }

                // Bordes finos en todas las celdas
                $sheet->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color'       => ['rgb' => 'DEE2E6'],
                        ],
                    ],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);

                // Centrar columnas de fecha/horas
                $sheet->getStyle('C' . $fila . ':E' . $fila)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // Centrar folio
                $sheet->getStyle('A' . $fila)->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            // Fila alternada (efecto cebra muy sutil) — opcional
            // Si prefieres filas limpias, comenta este bloque
            for ($fila = 3; $fila <= $ultimaFila; $fila += 2) {
                $sheet->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->applyFromArray([
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F8F9FA'],
                    ],
                ]);
                // Re-aplicar color de estatus (para que no se pierda en cebra)
                $estatus = (string) $sheet->getCell('G' . $fila)->getValue();
                $color   = null;
                switch ($estatus) {
                    case 'Activo':      $color = 'D4EDDA'; break;
                    case 'Pendiente':   $color = 'FFF3CD'; break;
                    case 'Justificado': $color = 'D1ECF1'; break;
                    case 'Falta':       $color = 'F8D7DA'; break;
                    case 'Retardo':     $color = 'FFE5B4'; break;
                }
                if ($color) {
                    $sheet->getStyle('G' . $fila)->applyFromArray([
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => $color],
                        ],
                        'font' => ['bold' => true],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                }
            }
        }

        // Congelar encabezado
        $sheet->freezePane('A2');

        // Filtro automático
        $sheet->setAutoFilter('A1:' . $ultimaCol . '1');

        return [];
    }
}