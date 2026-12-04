<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificacionPreferencia extends Model
{
    protected $table = 'notificacion_preferencias';

    protected $fillable = ['user_id', 'evento', 'silenciar', 'push', 'email', 'resumen_diario'];

    protected $casts = ['silenciar' => 'boolean', 'push' => 'boolean', 'email' => 'boolean', 'resumen_diario' => 'boolean'];
}
