<?php

namespace App\Exceptions;

class ExcepcionReglaAsistente extends ExcepcionReglaNegocio
{
    public static function claveReutilizada(): static
    {
        return new static('La clave de idempotencia ya se usó con otra solicitud distinta.', 409, 'CLAVE_IDEMPOTENCIA_REUTILIZADA');
    }

    public static function sinDisponibilidad(array $detalles): static
    {
        return new static(
            'Los equipos solicitados ya no están disponibles en esas fechas.',
            409,
            'SIN_DISPONIBILIDAD',
            [],
            ['detalles_indisponibles' => $detalles],
        );
    }

    public static function solicitudNoVinculable(string $estado): static
    {
        return new static("No se puede vincular un cliente a una solicitud en estado «{$estado}».", 422, 'SOLICITUD_NO_VINCULABLE');
    }

    public static function solicitudConCliente(): static
    {
        return new static('La solicitud ya tiene un cliente vinculado.', 422, 'SOLICITUD_CON_CLIENTE');
    }
}
