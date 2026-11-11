<?php

namespace App\Http\Requests\RH;

use Illuminate\Foundation\Http\FormRequest;

class RolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rolId = $this->route('role') ?? $this->route('rol') ?? $this->route('id');

        return [
            'folio' => 'required|string|max:50|unique:roles,folio' . ($rolId ? ",$rolId" : ''),
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'estatus' => 'required|in:Activo,Inactivo',
            // NUEVO: permisos opcionales (array de IDs existentes)
            'permisos' => 'nullable|array',
            'permisos.*' => 'integer|exists:permisos,id',
        ];
    }

    public function messages(): array
    {
        return [
            'folio.unique' => 'El folio ya está registrado.',
            'permisos.*.exists' => 'Uno de los permisos seleccionados no es válido.',
        ];
    }
}