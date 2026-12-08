<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArrendamientoHistorial extends Model
{
    public $timestamps = false;
    protected $table = 'arrendamiento_historial';
    protected $fillable = ['arrendamiento_id', 'accion', 'estatus_anterior', 'estatus_nuevo', 'comentario', 'user_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
}
