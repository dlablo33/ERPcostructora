<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemateHistorial extends Model
{
    public $timestamps = false;
    protected $table = 'remate_historial';
    protected $fillable = ['remate_id', 'accion', 'etapa_anterior', 'etapa_nueva', 'comentario', 'user_id', 'created_at'];
    protected $casts = ['created_at' => 'datetime'];

    public function usuario() { return $this->belongsTo(User::class, 'user_id'); }
}
