<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SatcatNominaRegimen extends Model
{
    use HasFactory;

    public const DESCRIPCIONES = [
        '02' => 'Sueldos (Incluye ingresos señalados en la fracción I del artículo 94 de LISR)',
        '03' => 'Jubilados',
        '04' => 'Pensionados',
        '05' => 'Asimilados Miembros Sociedades Cooperativas Produccion',
        '06' => 'Asimilados Integrantes Sociedades Asociaciones Civiles',
        '07' => 'Asimilados Miembros consejos',
        '08' => 'Asimilados comisionistas',
        '09' => 'Asimilados Honorarios',
        '10' => 'Asimilados acciones',
        '11' => 'Asimilados otros',
        '12' => 'Jubilados o Pensionados',
        '13' => 'Indemnización o Separación',
        '99' => 'Otro Regimen',
    ];

    protected $table = 'satcat_nomina_regimenes';
    protected $primaryKey = 'satcat_nomina_regimen_id';

    protected $fillable = [
        'clave',
        'descripcion',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function plantillas()
    {
        return $this->hasMany(Plantilla::class, 'satcat_nomina_regimenes_clave', 'clave');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeBuscar($query, $termino)
    {
        if ($termino) {
            return $query->where('descripcion', 'ILIKE', "%{$termino}%")
                         ->orWhere('clave', 'ILIKE', "%{$termino}%");
        }
        return $query;
    }
}