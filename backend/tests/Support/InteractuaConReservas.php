<?php

namespace Tests\Support;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\Cliente;
use App\Models\SolicitudAlquiler;
use Illuminate\Validation\ValidationException;

trait InteractuaConReservas
{
    use InteractuaConEquipos;

    protected function crearSolicitud(
        array $equipos,
        string $estado = 'pendiente',
        string $inicio = '2026-12-10',
        string $fin = '2026-12-15',
        ?Cliente $cliente = null,
    ): SolicitudAlquiler {
        $fabrica = SolicitudAlquiler::factory()->entreFechas($inicio, $fin);

        $fabrica = match ($estado) {
            'aprobada' => $fabrica->aprobada(),
            'rechazada' => $fabrica->rechazada(),
            'cancelado' => $fabrica->cancelado(),
            default => $fabrica,
        };

        $solicitud = $fabrica->create($cliente === null ? [] : ['cliente_id' => $cliente->id]);

        foreach ($equipos as $equipo) {
            $solicitud->detalles()->create(['equipo_id' => $equipo->id]);
        }

        return $solicitud;
    }

    protected function datosSolicitud(array $detalles, ?Cliente $cliente = null, array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => ($cliente ?? Cliente::factory()->create())->id,
            'inicio_solicitado' => '2026-12-10',
            'fin_solicitado' => '2026-12-15',
            'notas' => null,
            'detalles' => $detalles,
        ], $cambios);
    }

    protected function datosReservaDirecta(Cliente $cliente, array $ids, array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $cliente->id,
            'fecha_inicio' => '2026-12-10',
            'fecha_fin' => '2026-12-15',
            'ids_equipos' => $ids,
            'vence_en' => null,
        ], $cambios);
    }

    protected function assertViolacion(callable $accion, string $codigo, int $estado): array
    {
        try {
            $accion();
        } catch (ExcepcionReglaNegocio $e) {
            $respuesta = $e->render();

            $this->assertSame($estado, $respuesta->getStatusCode());
            $this->assertSame($codigo, $respuesta->getData(true)['codigo']);

            return $respuesta->getData(true);
        }

        $this->fail('La operación debía rechazarse.');
    }

    protected function assertValidacion(callable $accion, string $campo): void
    {
        try {
            $accion();
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($campo, $e->errors());

            return;
        }

        $this->fail('Debía rechazarse con un error de validación.');
    }
}
