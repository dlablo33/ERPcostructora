<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemateArchivo extends Model
{
    protected $table = 'remate_archivos';
    protected $fillable = ['remate_id', 'tipo', 'nombre_original', 'ruta', 'mime_type', 'tamano', 'created_by'];

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
