<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VentaPostventa extends Model
{
    protected $table = 'inm_postventa';
    protected $fillable = ['venta_id', 'categoria', 'descripcion', 'estatus', 'fecha_reporte', 'fecha_cierre', 'solucion', 'responsable_id', 'created_by'];
    protected $casts = ['fecha_reporte' => 'date', 'fecha_cierre' => 'date'];

    public function venta() { return $this->belongsTo(VentaInmueble::class, 'venta_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
}
