<?php

namespace App\Support;

/** Importe con letra para recibos: 1250000.5 → "UN MILLÓN DOSCIENTOS CINCUENTA MIL PESOS 50/100 M.N." */
class NumeroLetras
{
    private const UNIDADES = ['', 'UN', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ', 'ONCE', 'DOCE', 'TRECE',
        'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE', 'VEINTIÚN', 'VEINTIDÓS', 'VEINTITRÉS', 'VEINTICUATRO',
        'VEINTICINCO', 'VEINTISÉIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];
    private const DECENAS = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];
    private const CENTENAS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS', 'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    public static function pesos(float $monto): string
    {
        $monto = round(abs($monto), 2);
        $entero = (int) floor($monto);
        $centavos = (int) round(($monto - $entero) * 100);
        $letras = $entero === 0 ? 'CERO' : self::numero($entero);
        // "UN MILLÓN DE PESOS", "DOS MILLONES DE PESOS" (millones exactos llevan "DE")
        $de = $entero >= 1000000 && $entero % 1000000 === 0 ? ' DE' : '';
        return trim($letras) . $de . ($entero === 1 ? ' PESO ' : ' PESOS ') . str_pad($centavos, 2, '0', STR_PAD_LEFT) . '/100 M.N.';
    }

    public static function numero(int $n): string
    {
        if ($n >= 1000000000000) return (string) $n;
        $partes = [];
        $millones = intdiv($n, 1000000);
        $miles = intdiv($n % 1000000, 1000);
        $resto = $n % 1000;
        if ($millones) $partes[] = $millones === 1 ? 'UN MILLÓN' : self::miles($millones) . ' MILLONES';
        if ($miles) $partes[] = $miles === 1 ? 'MIL' : self::cientos($miles) . ' MIL';
        if ($resto) $partes[] = self::cientos($resto);
        return implode(' ', $partes);
    }

    private static function miles(int $n): string
    {
        $m = intdiv($n, 1000);
        $r = $n % 1000;
        return trim(($m ? ($m === 1 ? 'MIL' : self::cientos($m) . ' MIL') : '') . ($r ? ' ' . self::cientos($r) : ''));
    }

    private static function cientos(int $n): string
    {
        if ($n === 100) return 'CIEN';
        $c = intdiv($n, 100);
        $r = $n % 100;
        $txt = self::CENTENAS[$c];
        if ($r) {
            $txt .= ($txt ? ' ' : '') . ($r < 30 ? self::UNIDADES[$r] : self::DECENAS[intdiv($r, 10)] . ($r % 10 ? ' Y ' . self::UNIDADES[$r % 10] : ''));
        }
        return $txt;
    }
}
