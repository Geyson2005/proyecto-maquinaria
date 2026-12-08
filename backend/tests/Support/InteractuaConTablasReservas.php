<?php

namespace Tests\Support;

use Illuminate\Support\Facades\DB;

trait InteractuaConTablasReservas
{
    protected function insertCustomerId(int $usuarioId, string $documento = '12345678'): int
    {
        return DB::table('clientes')->insertGetId($this->customerRow($usuarioId, ['numero_documento' => $documento]));
    }

    protected function requestRow(int $usuarioId, ?int $clienteId, array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'REQ-'.strtoupper(substr(uniqid(), -8)),
            'cliente_id' => $clienteId,
            'inicio_solicitado' => '2026-12-01',
            'fin_solicitado' => '2026-12-05',
            'estado' => 'pendiente',
            'origen' => 'interno',
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertRequestId(int $usuarioId, ?int $clienteId, array $cambios = []): int
    {
        return DB::table('solicitudes_alquiler')->insertGetId($this->requestRow($usuarioId, $clienteId, $cambios));
    }

    protected function requestItemRow(int $solicitudId, array $cambios = []): array
    {
        return array_merge([
            'solicitud_alquiler_id' => $solicitudId,
            'cantidad' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function reservationRow(int $usuarioId, int $clienteId, array $cambios = []): array
    {
        return array_merge([
            'codigo' => 'RES-'.strtoupper(substr(uniqid(), -8)),
            'cliente_id' => $clienteId,
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-05',
            'estado' => 'activo',
            'creado_por' => $usuarioId,
            'created_at' => now(),
            'updated_at' => now(),
        ], $cambios);
    }

    protected function insertReservationId(int $usuarioId, int $clienteId, array $cambios = []): int
    {
        return DB::table('reservas')->insertGetId($this->reservationRow($usuarioId, $clienteId, $cambios));
    }
}
