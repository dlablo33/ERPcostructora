<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DesarrolloTramite extends Model
{
    protected $table = 'desarrollo_tramites';
    protected $fillable = ['desarrollo_id', 'clave', 'nombre', 'grupo', 'orden', 'estatus', 'dependencia', 'folio_oficio', 'fecha_solicitud',
        'fecha_limite', 'fecha_resolucion', 'vigencia_hasta', 'costo', 'responsable_id', 'notas', 'archivo_ruta', 'archivo_nombre'];
    protected $casts = ['fecha_solicitud' => 'date', 'fecha_limite' => 'date', 'fecha_resolucion' => 'date', 'vigencia_hasta' => 'date', 'costo' => 'float'];

    public function desarrollo() { return $this->belongsTo(Desarrollo::class, 'desarrollo_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }

    public function cerrado(): bool { return in_array($this->estatus, ['aprobado', 'no_aplica'], true); }
}
