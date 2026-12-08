<?php

namespace Tests\Support;

use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Cliente;
use App\Models\DetalleAlquiler;
use App\Models\DetalleReserva;
use App\Models\Equipo;
use App\Models\Reserva;

trait InteractuaConAlquileres
{
    use InteractuaConReservas;

    protected function crearReservaActiva(array $equipos, string $inicio = '2026-12-10', string $fin = '2026-12-15', ?Cliente $cliente = null): Reserva
    {
        $reserva = Reserva::factory()->entreFechas($inicio, $fin)->create($cliente === null ? [] : ['cliente_id' => $cliente->id]);

        foreach ($equipos as $equipo) {
            $detalle = DetalleReserva::factory()->create(['reserva_id' => $reserva->id, 'equipo_id' => $equipo->id]);

            BloqueoDisponibilidad::factory()->entreFechas($inicio, $fin)
                ->create(['equipo_id' => $equipo->id, 'detalle_reserva_id' => $detalle->id]);
        }

        return $reserva;
    }

    protected function crearAlquiler(array $equipos, string $estado = 'pendiente', string $inicio = '2026-12-10', string $fin = '2026-12-15', ?Cliente $cliente = null): Alquiler
    {
        $fabrica = Alquiler::factory()->entreFechas($inicio, $fin);

        if ($estado === 'activo') {
            $fabrica = $fabrica->activo();
        }

        $alquiler = $fabrica->create($cliente === null ? [] : ['cliente_id' => $cliente->id]);

        foreach ($equipos as $equipo) {
            $detalle = DetalleAlquiler::factory()->create(['alquiler_id' => $alquiler->id, 'equipo_id' => $equipo->id]);

            if ($estado === 'activo') {
                $detalle->forceFill(['estado' => 'entregado', 'fecha_entrega' => $inicio])->save();
                $equipo->forceFill(['estado' => 'alquilado'])->save();
            }

            BloqueoDisponibilidad::factory()->paraAlquiler()->entreFechas($inicio, $fin)
                ->create(['equipo_id' => $equipo->id, 'detalle_alquiler_id' => $detalle->id]);
        }

        return $alquiler;
    }

    protected function datosAlquilerDirecto(Cliente $cliente, array $ids, array $cambios = []): array
    {
        return array_merge([
            'cliente_id' => $cliente->id,
            'fecha_inicio' => '2026-12-10',
            'fecha_devolucion_prevista' => '2026-12-15',
            'ids_equipos' => $ids,
            'monto_total' => null,
        ], $cambios);
    }

    protected function datosEntrega(array $equipos, array $cambios = []): array
    {
        return array_merge([
            'fecha_entrega' => '2026-12-12',
            'nombre_receptor' => 'Juan Pérez',
            'notas' => null,
            'detalles' => array_map(fn (Equipo $equipo) => [
                'equipo_id' => $equipo->id,
                'condicion' => 'bueno',
                'accesorios' => 'Cuchara estándar',
                'observaciones' => null,
            ], $equipos),
        ], $cambios);
    }

    protected function datosDevolucion(array $equipos, string $resultado = 'bueno', array $cambios = []): array
    {
        return array_merge([
            'fecha_devolucion' => '2026-12-14',
            'notas' => null,
            'detalles' => array_map(fn (Equipo $equipo) => $this->lineaDevolucion($equipo, $resultado), $equipos),
        ], $cambios);
    }

    protected function lineaDevolucion(Equipo $equipo, string $resultado = 'bueno', array $cambios = []): array
    {
        return array_merge([
            'equipo_id' => $equipo->id,
            'condicion' => $resultado === 'bueno' ? 'bueno' : 'malo',
            'resultado' => $resultado,
            'accesorios' => null,
            'elementos_faltantes' => null,
            'descripcion_dano' => $resultado === 'danado' ? 'Daño en la cuchara' : null,
            'observaciones' => null,
        ], $cambios);
    }
}
