<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InmuebleArchivo extends Model
{
    protected $table = 'inmueble_archivos';
    protected $fillable = ['inmueble_id', 'tipo', 'nombre_original', 'ruta', 'mime_type', 'tamano', 'created_by'];

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
