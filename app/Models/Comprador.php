<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Prospecto o comprador de inmuebles (persona física o moral). */
class Comprador extends Model
{
    use SoftDeletes;

    protected $table = 'compradores';
    protected $fillable = ['nombre', 'telefono', 'email', 'rfc', 'curp', 'estado_civil', 'ocupacion', 'domicilio', 'origen', 'estatus',
        'presupuesto', 'forma_pago_interes', 'inmueble_interes_id', 'interes', 'proximo_contacto', 'asesor_id', 'notas', 'created_by'];
    protected $casts = ['presupuesto' => 'float', 'proximo_contacto' => 'date'];

    public const ORIGENES = ['portal' => 'Portal inmobiliario', 'redes' => 'Redes sociales', 'referido' => 'Referido', 'letrero' => 'Letrero / lona',
        'visita' => 'Visita a la obra', 'broker' => 'Broker / inmobiliaria', 'otro' => 'Otro'];
    public const ESTATUS = ['prospecto' => 'Prospecto', 'comprador' => 'Comprador', 'descartado' => 'Descartado'];
    public const ESTADOS_CIVILES = ['soltero' => 'Soltero(a)', 'casado_separacion' => 'Casado(a), separación de bienes',
        'casado_sociedad' => 'Casado(a), sociedad conyugal', 'union_libre' => 'Unión libre', 'otro' => 'Otro'];

    public function asesor() { return $this->belongsTo(User::class, 'asesor_id'); }
    public function inmuebleInteres() { return $this->belongsTo(Inmueble::class, 'inmueble_interes_id'); }
    public function ventas() { return $this->hasMany(VentaInmueble::class, 'comprador_id'); }
}
