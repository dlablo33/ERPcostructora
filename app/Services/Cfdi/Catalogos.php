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

    public const USOS = [
        'G01' => 'Adquisición de mercancías', 'G02' => 'Devoluciones, descuentos o bonificaciones', 'G03' => 'Gastos en general',
        'I01' => 'Construcciones', 'I02' => 'Mobiliario y equipo de oficina por inversiones', 'I03' => 'Equipo de transporte',
        'I04' => 'Equipo de cómputo y accesorios', 'I05' => 'Dados, troqueles, moldes, matrices y herramental', 'I06' => 'Comunicaciones telefónicas',
        'I07' => 'Comunicaciones satelitales', 'I08' => 'Otra maquinaria y equipo', 'D01' => 'Honorarios médicos, dentales y gastos hospitalarios',
        'D10' => 'Pagos por servicios educativos (colegiaturas)', 'S01' => 'Sin efectos fiscales', 'CP01' => 'Pagos', 'CN01' => 'Nómina',
    ];

    public const METODOS = ['PUE' => 'Pago en una sola exhibición', 'PPD' => 'Pago en parcialidades o diferido'];

    public const TIPOS = ['I' => 'Ingreso', 'E' => 'Egreso', 'P' => 'Pago', 'N' => 'Nómina', 'T' => 'Traslado'];

    public const RELACIONES = [
        '01' => 'Nota de crédito de los documentos relacionados', '02' => 'Nota de débito de los documentos relacionados',
        '03' => 'Devolución de mercancía sobre facturas o traslados previos', '04' => 'Sustitución de los CFDI previos',
        '05' => 'Traslados de mercancías facturados previamente', '06' => 'Factura generada por los traslados previos',
        '07' => 'CFDI por aplicación de anticipo',
    ];

    public const IMPUESTOS = ['001' => 'ISR', '002' => 'IVA', '003' => 'IEPS'];

    public const OBJETOS = ['01' => 'No objeto de impuesto', '02' => 'Sí objeto de impuesto', '03' => 'Sí objeto, no obligado al desglose', '04' => 'Sí objeto y no causa impuesto'];

    public const EXPORTACION = ['01' => 'No aplica', '02' => 'Definitiva', '03' => 'Temporal'];

    /** "601 - General de Ley Personas Morales" */
    public static function texto(array $catalogo, ?string $clave): string
    {
        if ($clave === null || $clave === '') return '';
        return isset($catalogo[$clave]) ? "{$clave} - {$catalogo[$clave]}" : $clave;
    }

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
