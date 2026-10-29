<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;

class UploadEquipmentFileRequest extends FormRequest
{

    // se verifica que el usuario puede subir archivos a ese equipo
    public function authorize(): bool
    {
        $equipment = $this->route('equipment');

        return $equipment instanceof Equipment
            && ($this->user()?->can('uploadFile', $equipment) ?? false);
    }

    // se verifica que el archivo es válido
    public function rules(): array
    {
        $mimes = implode(',', (array) config('maquinaria.files.mimes'));
        $maxKb = (int) config('maquinaria.files.max_kb');

        return [
            'file' => ['required', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }

    // se devuelve un mensaje de error
    public function messages(): array
    {
        $maxKb = (int) config('maquinaria.files.max_kb');

        return [
            'file.required' => 'Debe seleccionar un archivo.',
            'file.file' => 'El adjunto no es un archivo válido.',
            'file.mimes' => 'Formato no permitido. Use JPG, PNG, WEBP o PDF.',
            'file.max' => "El archivo supera el tamaño máximo de {$maxKb} KB.",
        ];
    }
}