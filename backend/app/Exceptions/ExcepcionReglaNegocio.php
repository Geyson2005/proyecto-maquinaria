<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

// Agrupa los errores de negocio para responder con mensajes y datos consistentes.
class ExcepcionReglaNegocio extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $estado = 422,
        private readonly string $errorCodigo = 'REGLA_NEGOCIO_INCUMPLIDA',
        private readonly array $headers = [],
        private readonly array $contexto = [],
    ) {
        parent::__construct($message);
    }

    public static function cuentaDesactivada(): self
    {
        return new self('Cuenta desactivada. Contacte al administrador.', 403, 'CUENTA_DESACTIVADA');
    }

    public static function demasiadosIntentos(int $segundos): self
    {
        return new self(
            "Demasiados intentos fallidos. Intente nuevamente en {$segundos} segundos.",
            429,
            'DEMASIADOS_INTENTOS',
            ['Retry-After' => (string) $segundos],
        );
    }

    public static function ultimoAdministrador(): self
    {
        return new self(
            'Debe existir al menos un administrador activo. La operación no está permitida.',
            422,
            'ULTIMO_ADMINISTRADOR',
        );
    }

    public static function categoriaEnUso(): self
    {
        return new self(
            'La categoría tiene equipos asociados y no puede eliminarse. Desactívela en su lugar.',
            409,
            'CATEGORIA_EN_USO',
        );
    }

    public static function transicionEstadoInvalida(string $desde, string $a): self
    {
        return new self(
            "No se puede cambiar el estado del equipo de «{$desde}» a «{$a}».",
            422,
            'TRANSICION_ESTADO_INVALIDA',
            [],
            ['desde' => $desde, 'hasta' => $a],
        );
    }

    public static function equipoNoDisponible(array $conflictos): self
    {
        return new self(
            'El equipo no está disponible en el periodo indicado.',
            409,
            'EQUIPO_NO_DISPONIBLE',
            [],
            ['conflictos' => $conflictos],
        );
    }

    public static function equipoTieneCompromisos(array $compromisos): self
    {
        return new self(
            'El equipo tiene reservas o alquileres vigentes y no puede desactivarse.',
            409,
            'EQUIPO_TIENE_COMPROMISOS',
            [],
            ['compromisos' => $compromisos],
        );
    }

    public static function transicionSolicitudInvalida(string $desde, string $a): self
    {
        return new self(
            "No se puede cambiar la solicitud de «{$desde}» a «{$a}».",
            422,
            'TRANSICION_SOLICITUD_INVALIDA',
            [],
            ['desde' => $desde, 'hasta' => $a],
        );
    }

    public static function solicitudNoEditable(): self
    {
        return new self('Solo se pueden modificar las solicitudes pendientes.', 422, 'SOLICITUD_NO_EDITABLE');
    }

    public static function solicitudNoAprobada(): self
    {
        return new self('Solo se puede reservar una solicitud aprobada.', 422, 'SOLICITUD_NO_APROBADA');
    }

    public static function solicitudYaReservada(): self
    {
        return new self('La solicitud ya tiene una reserva vigente.', 409, 'SOLICITUD_YA_RESERVADA');
    }

    public static function solicitudTieneReservaActiva(): self
    {
        return new self(
            'La solicitud tiene una reserva vigente. Cancele primero la reserva.',
            409,
            'SOLICITUD_TIENE_RESERVA_ACTIVA',
        );
    }

    public static function reservaNoCancelable(string $estado): self
    {
        return new self(
            "Solo se puede cancelar una reserva activa (estado actual: {$estado}).",
            422,
            'RESERVA_NO_CANCELABLE',
        );
    }

    public static function equipoIndisponible(array $indisponible): self
    {
        return new self(
            'Uno o más equipos no están disponibles en el periodo indicado.',
            409,
            'EQUIPO_NO_DISPONIBLE',
            [],
            ['indisponible' => $indisponible],
        );
    }

    public static function cotizacionIncompleta(array $detalles): self
    {
        return new self(
            'La cotización no se puede generar porque hay ítems sin importe calculable.',
            422,
            'COTIZACION_INCOMPLETA',
            [],
            ['detalles' => $detalles],
        );
    }

    public static function reservaNoActiva(string $estado): self
    {
        return new self(
            "Solo se puede alquilar una reserva activa (estado actual: {$estado}).",
            422,
            'RESERVA_NO_ACTIVA',
        );
    }

    public static function reservaYaAlquilada(): self
    {
        return new self('La reserva ya tiene un alquiler vigente.', 409, 'RESERVA_YA_ALQUILADA');
    }

    public static function alquilerNoCancelable(string $estado): self
    {
        return new self(
            "Solo se puede cancelar un alquiler pendiente de entrega (estado actual: {$estado}).",
            422,
            'ALQUILER_NO_CANCELABLE',
        );
    }

    public static function alquilerTieneEntregas(): self
    {
        return new self('El alquiler ya tiene entregas registradas y no puede cancelarse.', 409, 'ALQUILER_TIENE_ENTREGAS');
    }

    public static function alquilerNoEntregable(string $estado): self
    {
        return new self(
            "Solo se pueden responsableRegistro entregas en un alquiler pendiente de entrega (estado actual: {$estado}).",
            422,
            'ALQUILER_NO_ENTREGABLE',
        );
    }

    public static function alquilerNoDevuelto(string $estado): self
    {
        return new self(
            "Solo se pueden responsableRegistro devoluciones en un alquiler activo (estado actual: {$estado}).",
            422,
            'ALQUILER_NO_DEVOLVIBLE',
        );
    }

    public static function equipoNoPerteneceAlquiler(string $codigo): self
    {
        return new self("El equipo {$codigo} no pertenece al alquiler.", 422, 'EQUIPO_NO_PERTENECE_ALQUILER');
    }

    public static function detalleYaEntregado(string $codigo): self
    {
        return new self("El equipo {$codigo} ya fue entregado.", 409, 'DETALLE_YA_ENTREGADO');
    }

    public static function detalleYaDevuelto(string $codigo): self
    {
        return new self("El equipo {$codigo} ya fue devuelto.", 409, 'DETALLE_YA_DEVUELTO');
    }

    public static function equipoNoEntregable(array $equipos): self
    {
        return new self(
            'Uno o más equipos no están en condiciones de entregarse.',
            409,
            'EQUIPOS_NO_ENTREGABLES',
            [],
            ['equipos' => $equipos],
        );
    }

    public static function equipoTieneIncidenciasAbiertas(array $incidencias): self
    {
        return new self(
            'El equipo tiene incidencias abiertas y no puede pasar a Disponible.',
            409,
            'EQUIPO_TIENE_INCIDENCIAS_ABIERTAS',
            [],
            ['incidencias' => $incidencias],
        );
    }

    public static function transicionIncidenciaInvalida(string $desde, string $a): self
    {
        return new self(
            "No se puede cambiar la incidencia de «{$desde}» a «{$a}».",
            422,
            'TRANSICION_INCIDENCIA_INVALIDA',
            [],
            ['desde' => $desde, 'hasta' => $a],
        );
    }

    public function render(): JsonResponse
    {
        return response()->json(
            array_merge(['message' => $this->getMessage(), 'codigo' => $this->errorCodigo], $this->contexto),
            $this->estado,
            $this->headers,
        );
    }

    public function report(): bool
    {
        return true;
    }
}
