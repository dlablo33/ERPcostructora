<?php

namespace Database\Seeders;

use App\Models\SatcatNominaRegimen;
use Illuminate\Database\Seeder;

class SatcatNominaRegimenesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (SatcatNominaRegimen::DESCRIPCIONES as $clave => $descripcion) {
            SatcatNominaRegimen::updateOrCreate(
                ['clave' => (string) $clave],
                ['descripcion' => $descripcion, 'activo' => true],
            );
        }
    }
}
