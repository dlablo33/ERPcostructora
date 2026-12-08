<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArrendamientoDocumento extends Model
{
    protected $table = 'arrendamiento_documentos';
    protected $fillable = ['arrendamiento_id', 'tipo', 'nombre_original', 'ruta', 'mime_type', 'tamano', 'created_by'];

    public function esImagen(): bool
    {
        return str_starts_with((string) $this->mime_type, 'image/');
    }
}
