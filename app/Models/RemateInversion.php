<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Capital que un inversionista pone en un remate y el porcentaje de la utilidad que le toca. */
class RemateInversion extends Model
{
    use SoftDeletes;

    protected $table = 'remate_inversiones';
    protected $fillable = ['remate_id', 'inversionista_id', 'capital', 'participacion_pct', 'fecha', 'notas'];
    protected $casts = ['fecha' => 'date', 'capital' => 'float', 'participacion_pct' => 'float'];

    public function remate() { return $this->belongsTo(Remate::class, 'remate_id'); }
    public function inversionista() { return $this->belongsTo(Inversionista::class, 'inversionista_id'); }
}
