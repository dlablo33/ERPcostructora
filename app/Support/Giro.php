<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Giro de la empresa: qué negocios usa (constructora, remates, desarrolladora; pueden ser varios).
 * Decide qué modalidades de proyecto se ofrecen y qué menús/módulos inmobiliarios se muestran.
 * Se guarda en system_config (clave empresa_giro, JSON). Sin configurar = solo constructora,
 * así un cliente que no lo toca sigue viendo el ERP igual que siempre.
 */
class Giro
{
    public const CLAVE = 'empresa_giro';

    public const GIROS = [
        'constructora' => [
            'nombre' => 'Constructora',
            'descripcion' => 'Obra para clientes: presupuesto, contrato, estimaciones y facturación al cliente.',
            'icono' => 'fa-hard-hat',
            'modalidad' => 'obra_terceros',
        ],
        'remates' => [
            'nombre' => 'Inversión en remates',
            'descripcion' => 'Compra de casas en remate o subasta, remodelación y venta.',
            'icono' => 'fa-gavel',
            'modalidad' => 'remodelacion_remate',
        ],
        'desarrolladora' => [
            'nombre' => 'Desarrolladora',
            'descripcion' => 'Compra de terrenos, urbanización, lotificación, construcción de casas por lote y venta.',
            'icono' => 'fa-city',
            'modalidad' => 'desarrollo_propio',
        ],
        'arrendadora' => [
            'nombre' => 'Arrendamiento',
            'descripcion' => 'Renta de casas, locales y bodegas propias: contrato, cobranza mensual, depósito y mantenimiento.',
            'icono' => 'fa-key',
            'modalidad' => null,   // no crea proyectos propios: renta inmuebles de remates, desarrollos o compra directa
        ],
    ];

    /** Modalidad del proyecto: para quién se construye y cómo se obtiene el ingreso. */
    public const MODALIDADES = [
        'obra_terceros' => ['nombre' => 'Obra para cliente', 'corto' => 'Obra', 'propio' => false, 'color' => '#083CAE',
            'unidad' => null],
        'desarrollo_propio' => ['nombre' => 'Desarrollo propio (terreno y lotes)', 'corto' => 'Desarrollo', 'propio' => true, 'color' => '#2e7d32',
            'unidad' => 'DESINM'],
        'remodelacion_remate' => ['nombre' => 'Remodelación de remate', 'corto' => 'Remate', 'propio' => true, 'color' => '#b45309',
            'unidad' => 'REMATE'],
    ];

    private static ?array $cache = null;

    /** @return string[] giros activos */
    public static function activos(): array
    {
        if (self::$cache !== null) return self::$cache;
        $valor = null;
        try {
            if (Schema::hasTable('system_config')) {
                $valor = DB::table('system_config')->where('key', self::CLAVE)->whereNull('deleted_at')->value('value');
            }
        } catch (\Throwable $e) {
            $valor = null;
        }
        $giros = array_values(array_intersect(array_keys(self::GIROS), (array) json_decode((string) $valor, true)));
        return self::$cache = $giros ?: ['constructora'];
    }

    public static function tiene(string $giro): bool
    {
        return in_array($giro, self::activos(), true);
    }

    /** ¿Usa algún giro inmobiliario? (remates, desarrolladora o arrendamiento) */
    public static function inmobiliario(): bool
    {
        return self::tiene('remates') || self::tiene('desarrolladora') || self::tiene('arrendadora');
    }

    public static function rentas(): bool
    {
        return self::tiene('arrendadora');
    }

    public static function guardar(array $giros, ?int $userId = null): array
    {
        $giros = array_values(array_intersect(array_keys(self::GIROS), $giros)) ?: ['constructora'];
        $datos = [
            'value' => json_encode($giros), 'group' => 'empresa', 'type' => 'json', 'label' => 'Giro de la empresa',
            'description' => 'Negocios que usa la empresa: constructora, remates, desarrolladora, arrendamiento.',
            'is_editable' => true, 'is_visible' => false, 'updated_by' => $userId, 'updated_at' => now(), 'deleted_at' => null,
        ];
        if (DB::table('system_config')->where('key', self::CLAVE)->exists()) {
            DB::table('system_config')->where('key', self::CLAVE)->update($datos);
        } else {
            DB::table('system_config')->insert($datos + ['key' => self::CLAVE, 'created_by' => $userId, 'created_at' => now()]);
        }
        self::$cache = null;
        return self::activos();
    }

    /** Modalidades que se ofrecen en el alta según el giro (más la del proyecto que se edita, si es otra). */
    public static function modalidades(?string $incluir = null): array
    {
        $claves = array_filter(array_map(fn ($g) => self::GIROS[$g]['modalidad'], self::activos()));
        if ($incluir && isset(self::MODALIDADES[$incluir])) $claves[] = $incluir;
        return array_intersect_key(self::MODALIDADES, array_flip($claves));
    }

    public static function esPropio(?string $modalidad): bool
    {
        return (bool) (self::MODALIDADES[$modalidad ?: 'obra_terceros']['propio'] ?? false);
    }
}
