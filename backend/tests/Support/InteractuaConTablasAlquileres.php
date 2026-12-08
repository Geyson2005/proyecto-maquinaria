<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

trait InteractuaConTablasAlquileres
{
    use InteractuaConTablasReservas;

    protected function rentalRow(int $usuarioId, int $clienteId, array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'ALQ-'.strtoupper(substr(uniqid(), -8)),
            'cliente_id' => $clienteId,
            'fecha_inicio' => '2026-12-01',
            'fecha_devolucion_prevista' => '2026-12-05',
            'estado' => 'pendiente_entrega',
            'monto_total' => 1000,
            'origen_monto' => 'manual',
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertRentalId(int $usuarioId, int $clienteId, array $cambios = []): int
    {
        return DB::table('alquileres')->insertGetId($this->rentalRow($usuarioId, $clienteId, $cambios));
    }

    protected function rentalItemRow(int $alquilerId, int $equipoId, array $cambios = []): array
    {
        return array_merge([
            'alquiler_id' => $alquilerId,
            'equipo_id' => $equipoId,
            'estado' => 'pendiente_entrega',
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertRentalItemId(int $alquilerId, int $equipoId, array $cambios = []): int
    {
        return DB::table('detalles_alquileres')->insertGetId($this->rentalItemRow($alquilerId, $equipoId, $cambios));
    }

    protected function insertDeliveryId(int $alquilerId, int $usuarioId, array $cambios = []): int
    {
        return DB::table('entregas')->insertGetId(array_merge([
            'alquiler_id' => $alquilerId,
            'fecha_entrega' => '2026-12-01',
            'entregado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios));
    }

    protected function deliveryItemRow(int $entregaId, int $alquilerDetalleId, array $cambios = []): array
    {
        return array_merge([
            'entrega_id' => $entregaId,
            'detalle_alquiler_id' => $alquilerDetalleId,
            'condicion' => 'bueno',
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertDeliveryItemId(int $entregaId, int $alquilerDetalleId, array $cambios = []): int
    {
        return DB::table('detalles_entregas')->insertGetId($this->deliveryItemRow($entregaId, $alquilerDetalleId, $cambios));
    }

    protected function insertRentalReturnId(int $alquilerId, int $usuarioId, array $cambios = []): int
    {
        return DB::table('devoluciones_alquiler')->insertGetId(array_merge([
            'alquiler_id' => $alquilerId,
            'fecha_devolucion' => '2026-12-05',
            'registrado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios));
    }

    protected function returnItemRow(int $devolucionId, int $alquilerDetalleId, array $cambios = []): array
    {
        return array_merge([
            'devolucion_alquiler_id' => $devolucionId,
            'detalle_alquiler_id' => $alquilerDetalleId,
            'condicion' => 'bueno',
            'resultado' => 'bueno',
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertReturnItemId(int $devolucionId, int $alquilerDetalleId, array $cambios = []): int
    {
        return DB::table('detalles_devoluciones')->insertGetId($this->returnItemRow($devolucionId, $alquilerDetalleId, $cambios));
    }
}
