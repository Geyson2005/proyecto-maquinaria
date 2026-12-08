<?php

namespace App\Services\Categories;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\CategoriaEquipo;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Gestiona las categorías y comprueba sus restricciones antes de modificarlas o eliminarlas.
class ServicioCategoria
{
    private const CAMPOS_AUDITADOS = ['nombre', 'descripcion', 'esta_activo'];

    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function crear(array $datos, Usuario $actor): CategoriaEquipo
    {
        try {
            return DB::transaction(function () use ($datos, $actor): CategoriaEquipo {
                $categoria = new CategoriaEquipo;
                $categoria->fill($datos);
                $categoria->forceFill(['esta_activo' => true, 'creado_por' => $actor->id]);
                $categoria->save();

                $this->auditoria->registrar(
                    'categoria.creada',
                    $categoria,
                    null,
                    $this->auditoria->instantanea($categoria, self::CAMPOS_AUDITADOS),
                    $actor,
                );

                return $categoria;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->nombreDuplicado();
        }
    }

    public function actualizar(CategoriaEquipo $categoria, array $datos, Usuario $actor): CategoriaEquipo
    {
        try {
            return DB::transaction(function () use ($categoria, $datos, $actor): CategoriaEquipo {
                $categoria->fill($datos);

                [$anterior, $nuevo] = $this->auditoria->cambios($categoria);

                if ($nuevo !== []) {
                    $categoria->forceFill(['actualizado_por' => $actor->id])->save();
                    $this->auditoria->registrar('categoria.actualizada', $categoria, $anterior, $nuevo, $actor);
                }

                return $categoria;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->nombreDuplicado();
        }
    }

    public function establecerActivo(CategoriaEquipo $categoria, bool $activo, Usuario $actor): CategoriaEquipo
    {
        return DB::transaction(function () use ($categoria, $activo, $actor): CategoriaEquipo {
            if ($categoria->esta_activo === $activo) {
                return $categoria;
            }

            $categoria->forceFill(['esta_activo' => $activo, 'actualizado_por' => $actor->id])->save();

            $this->auditoria->registrar(
                $activo ? 'categoria.activated' : 'categoria.deactivated',
                $categoria,
                ['esta_activo' => ! $activo],
                ['esta_activo' => $activo],
                $actor,
            );

            return $categoria;
        });
    }

    public function eliminar(CategoriaEquipo $categoria, Usuario $actor): void
    {
        try {
            DB::transaction(function () use ($categoria, $actor): void {
                $instantanea = $this->auditoria->instantanea($categoria, self::CAMPOS_AUDITADOS);

                $categoria->delete();

                $this->auditoria->registrar('categoria.eliminada', $categoria, $instantanea, null, $actor);
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? $e->getCode()) === '23503') {
                throw ExcepcionReglaNegocio::categoriaEnUso();
            }

            throw $e;
        }
    }

    private function nombreDuplicado(): ValidationException
    {
        return ValidationException::withMessages([
            'nombre' => ['Ya existe una categoría con ese nombre.'],
        ]);
    }
}
