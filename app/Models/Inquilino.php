<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Arrendatario: persona física o moral que renta un inmueble. Sus datos fiscales sirven para el CFDI de la renta. */
class Inquilino extends Model
{
    use SoftDeletes;

    protected $table = 'inquilinos';
    protected $fillable = ['tipo_persona', 'nombre', 'rfc', 'curp', 'regimen_fiscal', 'codigo_postal', 'uso_cfdi', 'email', 'telefono',
        'domicilio', 'identificacion_tipo', 'identificacion_numero', 'ocupacion', 'ingreso_mensual', 'representante_legal', 'contacto_id',
        'notas', 'created_by'];
    protected $casts = ['ingreso_mensual' => 'float'];

    public const TIPOS = ['fisica' => 'Persona física', 'moral' => 'Persona moral'];
    public const IDENTIFICACIONES = ['ine' => 'INE', 'pasaporte' => 'Pasaporte', 'cedula' => 'Cédula profesional', 'residencia' => 'Tarjeta de residencia', 'otra' => 'Otra'];

    public function arrendamientos() { return $this->hasMany(Arrendamiento::class, 'inquilino_id'); }
}
