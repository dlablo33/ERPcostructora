<?php

namespace App\Services\Cfdi;

use Illuminate\Support\Facades\DB;

/** Catálogos del SAT que necesita el timbrado (con respaldo en código si la tabla del catálogo está vacía). */
class Catalogos
{
    public const REGIMENES = [
        '601' => 'General de Ley Personas Morales',
        '603' => 'Personas Morales con Fines no Lucrativos',
        '605' => 'Sueldos y Salarios e Ingresos Asimilados a Salarios',
        '606' => 'Arrendamiento',
        '607' => 'Régimen de Enajenación o Adquisición de Bienes',
        '608' => 'Demás ingresos',
        '610' => 'Residentes en el Extranjero sin Establecimiento Permanente en México',
        '611' => 'Ingresos por Dividendos (socios y accionistas)',
        '612' => 'Personas Físicas con Actividades Empresariales y Profesionales',
        '614' => 'Ingresos por intereses',
        '615' => 'Régimen de los ingresos por obtención de premios',
        '616' => 'Sin obligaciones fiscales',
        '620' => 'Sociedades Cooperativas de Producción que optan por diferir sus ingresos',
        '621' => 'Incorporación Fiscal',
        '622' => 'Actividades Agrícolas, Ganaderas, Silvícolas y Pesqueras',
        '623' => 'Opcional para Grupos de Sociedades',
        '624' => 'Coordinados',
        '625' => 'Régimen de las Actividades Empresariales con ingresos a través de Plataformas Tecnológicas',
        '626' => 'Régimen Simplificado de Confianza',
    ];

    /** @return array<int, array{clave:string, descripcion:string}> */
    public static function regimenes(): array
    {
        $tabla = DB::table('satcat_regimen_fiscal')->orderBy('clave')->get(['clave', 'descripcion']);
        if ($tabla->isNotEmpty()) return $tabla->map(fn ($r) => ['clave' => (string) $r->clave, 'descripcion' => $r->descripcion])->all();
        return collect(self::REGIMENES)->map(fn ($d, $c) => ['clave' => (string) $c, 'descripcion' => $d])->values()->all();
    }

    public static function claveRegimenValida(string $clave): bool
    {
        return collect(self::regimenes())->contains('clave', $clave);
    }
}
