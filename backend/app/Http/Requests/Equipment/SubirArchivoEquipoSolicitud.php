<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipo;
use Illuminate\Foundation\Http\FormRequest;

// Valida los datos y permisos de la operación «subir archivo equipo» antes de llegar al controlador.
class SubirArchivoEquipoSolicitud extends FormRequest
{
    // se verifica que el usuario puede subir archivos a ese equipo
    public function authorize(): bool
    {
        $equipos = $this->route('equipos');

        return $equipos instanceof Equipo
            && ($this->user()?->can('subirArchivo', $equipos) ?? false);
    }

    // se verifica que el archivo es válido
    public function rules(): array
    {
        $mimes = implode(',', (array) config('maquinaria.archivos.mimes'));
        $maximoKb = (int) config('maquinaria.archivos.max_kb');

        return [
            'file' => ['required', 'file', "mimes:{$mimes}", "max:{$maximoKb}"],
        ];
    }

    // se devuelve un mensaje de error
    public function messages(): array
    {
        $maximoKb = (int) config('maquinaria.archivos.max_kb');

        return [
            'file.required' => 'Debe seleccionar un archivo.',
            'file.file' => 'El adjunto no es un archivo válido.',
            'file.mimes' => 'Formato no permitido. Use JPG, PNG, WEBP o PDF.',
            'file.max' => "El archivo supera el tamaño máximo de {$maximoKb} KB.",
        ];
    }
}
