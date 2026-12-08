<?php

namespace Tests\Support;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class ServicioAuditoriaFallida extends ServicioAuditoria
{
    public function registrar(string $accion, Model $entidad, ?array $anterior = null, ?array $nuevo = null, ?Usuario $actor = null): RegistroAuditoria
    {
        throw new RuntimeException('Fallo simulado de auditoría.');
    }
}
