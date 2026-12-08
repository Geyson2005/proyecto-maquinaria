<?php

namespace App\Services\Audit;

use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

// Guarda quién hizo cada cambio y los valores necesarios para revisar lo ocurrido después.
class ServicioAuditoria
{
    private const CAMPOS_SENSIBLES = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
    ];

    public function registrar(string $accion, Model $entidad, ?array $anterior = null, ?array $nuevo = null, ?Usuario $actor = null): RegistroAuditoria
    {
        return $this->escribir(
            $accion,
            Str::snake(class_basename($entidad)),
            $entidad->getKey(),
            $anterior,
            $nuevo,
            $actor,
        );
    }

    public function registrarEvento(string $accion, string $tipoEntidad, ?int $entidadId = null, ?array $nuevo = null, ?Usuario $actor = null): RegistroAuditoria
    {
        return $this->escribir($accion, $tipoEntidad, $entidadId, null, $nuevo, $actor);
    }

    public function instantanea(Model $modelo, array $claves): array
    {
        $valores = [];

        foreach ($claves as $clave) {
            $valores[$clave] = $this->normalizar($modelo->getAttribute($clave));
        }

        return $this->limpiarDatos($valores);
    }

    public function cambios(Model $modelo): array
    {
        $modificados = $this->limpiarDatos(Arr::except($modelo->getDirty(), ['updated_at']));

        $anterior = [];
        $nuevo = [];

        foreach (array_keys($modificados) as $clave) {
            $anterior[$clave] = $this->normalizar($modelo->getOriginal($clave));
            $nuevo[$clave] = $this->normalizar($modelo->getAttribute($clave));
        }

        return [$anterior, $nuevo];
    }

    private function escribir(string $accion, string $tipoEntidad, mixed $entidadId, ?array $anterior, ?array $nuevo, ?Usuario $actor): RegistroAuditoria
    {
        $actor ??= Auth::user();
        $solicitud = request();
        $agenteUsuario = $solicitud->userAgent();

        return RegistroAuditoria::create([
            'usuario_id' => $actor?->getKey(),
            'accion' => $accion,
            'tipo_entidad' => $tipoEntidad,
            'entidad_id' => $entidadId,
            'valores_anteriores' => $anterior === null ? null : $this->limpiarDatos($anterior),
            'valores_nuevos' => $nuevo === null ? null : $this->limpiarDatos($nuevo),
            'ip' => $solicitud->ip(),
            'agente_usuario' => $agenteUsuario ? Str::limit($agenteUsuario, 500, '') : null,
        ]);
    }

    private function limpiarDatos(array $datos): array
    {
        // Excluyo las credenciales del nivel principal antes de guardar la información en auditoría.
        return Arr::except($datos, self::CAMPOS_SENSIBLES);
    }

    private function normalizar(mixed $valor): mixed
    {
        if ($valor instanceof BackedEnum) {
            return $valor->value;
        }

        if ($valor instanceof DateTimeInterface) {
            return $valor->format('Y-m-d\TH:i:sP');
        }

        return $valor;
    }
}
