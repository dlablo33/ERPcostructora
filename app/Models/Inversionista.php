<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Persona o empresa que aporta capital a remates a cambio de una parte de la utilidad. */
class Inversionista extends Model
{
    use SoftDeletes;

    protected $table = 'inversionistas';
    protected $fillable = ['nombre', 'rfc', 'telefono', 'email', 'banco', 'clabe', 'notas', 'activo', 'created_by'];
    protected $casts = ['activo' => 'boolean'];

    public function inversiones() { return $this->hasMany(RemateInversion::class, 'inversionista_id'); }
}
