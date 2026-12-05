<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemateChecklist extends Model
{
    protected $table = 'remate_checklist';
    protected $fillable = ['remate_id', 'clave', 'nombre', 'grupo', 'orden', 'fecha_limite', 'completado_at', 'completado_por', 'notas'];
    protected $casts = ['fecha_limite' => 'date', 'completado_at' => 'datetime'];

    public function remate() { return $this->belongsTo(Remate::class, 'remate_id'); }
    public function completadoPor() { return $this->belongsTo(User::class, 'completado_por'); }
}
