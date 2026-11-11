<?php

namespace Database\Seeders;

use App\Models\Permiso;
use Illuminate\Database\Seeder;

class PermisoSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = [
            // Roles
            ['nombre' => 'Ver roles',        'slug' => 'roles.ver',        'modulo' => 'Roles',        'descripcion' => 'Listar y ver roles'],
            ['nombre' => 'Crear roles',      'slug' => 'roles.crear',      'modulo' => 'Roles',        'descripcion' => 'Crear nuevos roles'],
            ['nombre' => 'Editar roles',     'slug' => 'roles.editar',     'modulo' => 'Roles',        'descripcion' => 'Editar roles existentes'],
            ['nombre' => 'Eliminar roles',   'slug' => 'roles.eliminar',   'modulo' => 'Roles',        'descripcion' => 'Eliminar roles'],
            // Puestos
            ['nombre' => 'Ver puestos',      'slug' => 'puestos.ver',      'modulo' => 'Puestos',      'descripcion' => 'Listar y ver puestos'],
            ['nombre' => 'Crear puestos',    'slug' => 'puestos.crear',    'modulo' => 'Puestos',      'descripcion' => 'Crear nuevos puestos'],
            ['nombre' => 'Editar puestos',   'slug' => 'puestos.editar',   'modulo' => 'Puestos',      'descripcion' => 'Editar puestos existentes'],
            ['nombre' => 'Eliminar puestos', 'slug' => 'puestos.eliminar', 'modulo' => 'Puestos',      'descripcion' => 'Eliminar puestos'],
            // Empleados
            ['nombre' => 'Ver empleados',    'slug' => 'empleados.ver',    'modulo' => 'Empleados',    'descripcion' => 'Listar y ver empleados'],
            ['nombre' => 'Crear empleados',  'slug' => 'empleados.crear',  'modulo' => 'Empleados',    'descripcion' => 'Crear nuevos empleados'],
            // Nómina
            ['nombre' => 'Ver nómina',       'slug' => 'nomina.ver',       'modulo' => 'Nómina',       'descripcion' => 'Ver cálculos de nómina'],
            ['nombre' => 'Calcular nómina',  'slug' => 'nomina.calcular',  'modulo' => 'Nómina',       'descripcion' => 'Ejecutar cálculo de nómina'],
            // Finanzas
            ['nombre' => 'Ver movimientos',  'slug' => 'finanzas.ver',     'modulo' => 'Finanzas',     'descripcion' => 'Ver movimientos bancarios'],
            ['nombre' => 'Crear movimientos','slug' => 'finanzas.crear',   'modulo' => 'Finanzas',     'descripcion' => 'Registrar movimientos'],
        ];

        foreach ($permisos as $permiso) {
            Permiso::updateOrCreate(
                ['slug' => $permiso['slug']],
                $permiso
            );
        }

        $this->command->info('Permisos base creados: ' . count($permisos));
    }
}