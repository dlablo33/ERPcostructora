<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InmuebleHistorial extends Model
{
    public $timestamps = false;
    protected $table = 'inmueble_historial';
    protected $fillable = ['inmueble_id', 'accion', 'estatus_anterior', 'estatus_nuevo', 'comentario', 'user_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
}
