<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrupoPresupuesto extends Model
{
    protected $table = 'grupos_presupuesto';

    public $timestamps = false;

    protected $fillable = ['proyecto_id', 'grupo_padre_id', 'tipo', 'nombre'];

    public function padre()
    {
        return $this->belongsTo(self::class, 'grupo_padre_id');
    }

    public static function resolver(int $proyectoId, array $ruta): ?int
    {
        $padreId = 0;
        foreach ($ruta as $tipo => $nombre) {
            if ($nombre === null || $nombre === '') {
                continue;
            }

            $padreId = self::firstOrCreate([
                'proyecto_id' => $proyectoId,
                'grupo_padre_id' => $padreId,
                'tipo' => $tipo,
                'nombre' => $nombre,
            ])->id;
        }

        return $padreId ?: null;
    }
}
