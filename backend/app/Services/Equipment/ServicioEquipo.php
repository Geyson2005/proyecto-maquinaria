<?php

namespace App\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Registra y actualiza la ficha del equipo, junto con su estado inicial y la auditoría.
class ServicioEquipo
{
    private const CAMPOS_AUDITADOS = [
        'codigo', 'nombre', 'categoria_id', 'marca', 'modelo', 'numero_serie',
        'descripcion', 'ubicacion', 'tarifa_diaria', 'estado',
    ];

    // aqui recibe el servicio de auditoría y el de estados

    public function __construct(
        private readonly ServicioAuditoria $auditoria,
        private readonly ServicioEquipoEstado $estados,
    ) {}

    public function crear(array $datos, Usuario $actor): Equipo
    {
        // comprueba que exista categoria y este activa
        $this->validarCategoriaActiva((int) $datos['categoria_id']);

        try {
            return DB::transaction(function () use ($datos, $actor): Equipo {
                $equipos = new Equipo;
                // normaliza los datos
                $equipos->fill($this->normalizar($datos));
                // asigna el estado inicial y el usuario que lo creo
                $equipos->forceFill([
                    'estado' => EstadoEquipo::Disponible->value,
                    'creado_por' => $actor->id,
                ])->save();

                $this->estados->registrarInicial($equipos, $actor);

                // se registra en auditoria
                $this->auditoria->registrar(
                    'equipo.creado',
                    $equipos,
                    null,
                    $this->auditoria->instantanea($equipos, self::CAMPOS_AUDITADOS),
                    $actor,
                );

                return $equipos;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->duplicado($e);
        }
    }

    public function actualizar(Equipo $equipos, array $datos, Usuario $actor): Equipo
    {
        // comprueba que exista categoria y este activa
        if (isset($datos['categoria_id']) && (int) $datos['categoria_id'] !== $equipos->categoria_id) {
            $this->validarCategoriaActiva((int) $datos['categoria_id']);
        }

        try {
            // se actualiza el equipo
            return DB::transaction(function () use ($equipos, $datos, $actor): Equipo {
                $equipos->fill($this->normalizar($datos));

                [$anterior, $nuevo] = $this->auditoria->cambios($equipos);

                if ($nuevo !== []) {
                    $equipos->forceFill(['actualizado_por' => $actor->id])->save();
                    $this->auditoria->registrar('equipo.actualizado', $equipos, $anterior, $nuevo, $actor);
                }

                return $equipos;
            });
        } catch (UniqueConstraintViolationException $e) {
            throw $this->duplicado($e);
        }
    }

    private function validarCategoriaActiva(int $categoriaId): void
    {
        $categoria = CategoriaEquipo::query()->find($categoriaId);

        if ($categoria === null || ! $categoria->esta_activo) {
            throw ValidationException::withMessages([
                'categoria_id' => ['La categoría seleccionada no está activa.'],
            ]);
        }
    }

    private function normalizar(array $datos): array
    {
        if (isset($datos['codigo']) && is_string($datos['codigo'])) {
            $datos['codigo'] = strtoupper(trim($datos['codigo']));
        }

        foreach (['numero_serie', 'descripcion'] as $campo) {
            if (array_key_exists($campo, $datos)) {
                $valor = is_string($datos[$campo]) ? trim($datos[$campo]) : $datos[$campo];
                $datos[$campo] = $valor === '' ? null : $valor;
            }
        }

        return $datos;
    }

    private function duplicado(UniqueConstraintViolationException $e): ValidationException
    {
        if (str_contains($e->getMessage(), 'equipos_serial_number_lower_unique')) {
            return ValidationException::withMessages([
                'numero_serie' => ['Ya existe un equipo con ese número de serie.'],
            ]);
        }

        return ValidationException::withMessages([
            'codigo' => ['Ya existe un equipo con ese código.'],
        ]);
    }
}
