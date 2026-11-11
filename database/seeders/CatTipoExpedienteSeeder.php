<?php

namespace Database\Seeders;

use App\Models\CatTipoExpediente;
use Illuminate\Database\Seeder;

class CatTipoExpedienteSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            [
                'nombre'               => 'Falta injustificada',
                'descripcion'          => 'Ausencia al trabajo sin justificación válida.',
                'requiere_comprobante' => false,
                'dias_maximos'         => null,
            ],
            [
                'nombre'               => 'Falta justificada',
                'descripcion'          => 'Ausencia con justificación documentada.',
                'requiere_comprobante' => true,
                'dias_maximos'         => 3,
            ],
            [
                'nombre'               => 'Retardo',
                'descripcion'          => 'Llegada tarde al centro de trabajo.',
                'requiere_comprobante' => false,
                'dias_maximos'         => null,
            ],
            [
                'nombre'               => 'Permiso con goce de sueldo',
                'descripcion'          => 'Permiso autorizado sin afectación salarial.',
                'requiere_comprobante' => true,
                'dias_maximos'         => 5,
            ],
            [
                'nombre'               => 'Permiso sin goce de sueldo',
                'descripcion'          => 'Permiso autorizado con descuento salarial.',
                'requiere_comprobante' => true,
                'dias_maximos'         => 10,
            ],
            [
                'nombre'               => 'Incapacidad',
                'descripcion'          => 'Incapacidad médica expedida por institución de salud.',
                'requiere_comprobante' => true,
                'dias_maximos'         => 365,
            ],
            [
                'nombre'               => 'Vacaciones',
                'descripcion'          => 'Periodo vacacional autorizado.',
                'requiere_comprobante' => false,
                'dias_maximos'         => 20,
            ],
            [
                'nombre'               => 'Comisión oficial',
                'descripcion'          => 'Actividad laboral fuera de las instalaciones.',
                'requiere_comprobante' => true,
                'dias_maximos'         => 15,
            ],
            [
                'nombre'               => 'Acta administrativa',
                'descripcion'          => 'Registro formal de hechos relevantes del empleado.',
                'requiere_comprobante' => true,
                'dias_maximos'         => null,
            ],
            [
                'nombre'               => 'Cambio de área',
                'descripcion'          => 'Movimiento del empleado a otro departamento.',
                'requiere_comprobante' => true,
                'dias_maximos'         => null,
            ],
        ];

        foreach ($tipos as $tipo) {
            CatTipoExpediente::updateOrCreate(
                ['nombre' => $tipo['nombre']],
                $tipo
            );
        }

        $this->command->info(
            '✅ Catálogo de tipos de expedientes sembrado (' . count($tipos) . ' registros).'
        );
    }
}