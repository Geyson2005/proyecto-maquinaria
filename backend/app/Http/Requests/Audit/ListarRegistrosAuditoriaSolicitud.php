<?php

namespace App\Http\Requests\Audit;

use App\Http\Requests\ListaSolicitud;
use App\Models\RegistroAuditoria;

// Valida los datos y permisos de la operación «listar registros auditoria» antes de llegar al controlador.
class ListarRegistrosAuditoriaSolicitud extends ListaSolicitud
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', RegistroAuditoria::class) ?? false;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'usuario_id' => ['nullable', 'integer'],
            'accion' => ['nullable', 'string', 'max:60'],
            'tipo_entidad' => ['nullable', 'string', 'max:100'],
            'entidad_id' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
    }
}
