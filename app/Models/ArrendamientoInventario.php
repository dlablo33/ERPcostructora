<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArrendamientoInventario extends Model
{
    protected $table = 'arrendamiento_inventario';
    protected $fillable = ['arrendamiento_id', 'orden', 'area', 'elemento', 'cantidad', 'estado_entrega', 'estado_devolucion', 'notas'];
}
