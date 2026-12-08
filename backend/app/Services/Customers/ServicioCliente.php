<?php

namespace App\Services\Customers;

use App\Models\Cliente;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Gestiona los datos del cliente y deja constancia de los cambios en auditoría.
class ServicioCliente
{
    private const CAMPOS_AUDITADOS = [
        'tipo_documento', 'numero_documento', 'nombre', 'nombre_contacto',
        'telefono', 'email', 'direccion', 'notas', 'esta_activo',
    ];

    public function __construct(private readonly ServicioAuditoria $auditoria) {}

    public function crear(array $datos, Usuario $actor): Cliente
    {
        try {
            return DB::transaction(function () use ($datos, $actor): Cliente {
                $cliente = new Cliente;
                $cliente->fill($datos);
                $cliente->forceFill(['esta_activo' => true, 'creado_por' => $actor->id]);
                $cliente->save();

                $this->auditoria->registrar(
                    'cliente.creado',
                    $cliente,
                    null,
                    $this->auditoria->instantanea($cliente, self::CAMPOS_AUDITADOS),
                    $actor,
                );

                return $cliente;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->documentoDuplicado();
        }
    }

    public function actualizar(Cliente $cliente, array $datos, Usuario $actor): Cliente
    {
        try {
            return DB::transaction(function () use ($cliente, $datos, $actor): Cliente {
                $cliente->fill($datos);

                [$anterior, $nuevo] = $this->auditoria->cambios($cliente);

                if ($nuevo !== []) {
                    $cliente->forceFill(['actualizado_por' => $actor->id])->save();
                    $this->auditoria->registrar('cliente.actualizado', $cliente, $anterior, $nuevo, $actor);
                }

                return $cliente;
            });
        } catch (UniqueConstraintViolationException) {
            throw $this->documentoDuplicado();
        }
    }

    public function establecerActivo(Cliente $cliente, bool $activo, Usuario $actor): Cliente
    {
        return DB::transaction(function () use ($cliente, $activo, $actor): Cliente {
            if ($cliente->esta_activo === $activo) {
                return $cliente;
            }

            $cliente->forceFill(['esta_activo' => $activo, 'actualizado_por' => $actor->id])->save();

            $this->auditoria->registrar(
                $activo ? 'cliente.activated' : 'cliente.deactivated',
                $cliente,
                ['esta_activo' => ! $activo],
                ['esta_activo' => $activo],
                $actor,
            );

            return $cliente;
        });
    }

    private function documentoDuplicado(): ValidationException
    {
        return ValidationException::withMessages([
            'numero_documento' => ['Ya existe un cliente con ese tipo y número de documento.'],
        ]);
    }
}
