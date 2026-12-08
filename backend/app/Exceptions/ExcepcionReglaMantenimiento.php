<?php

namespace App\Exceptions;

class ExcepcionReglaMantenimiento extends ExcepcionReglaNegocio
{
    public static function noIniciable(string $estado): self
    {
        return new self("No se puede iniciar el mantenimiento en el estado actual ({$estado}).", 422, 'MANTENIMIENTO_NO_INICIABLE');
    }

    public static function noCompletable(string $estado): self
    {
        return new self("No se puede completar el mantenimiento en el estado actual ({$estado}).", 422, 'MANTENIMIENTO_NO_COMPLETABLE');
    }

    public static function noCancelable(string $estado): self
    {
        return new self("No se puede cancelar el mantenimiento en el estado actual ({$estado}).", 422, 'MANTENIMIENTO_NO_CANCELABLE');
    }

    public static function equipoNoAdmiteMantenimiento(string $estado): self
    {
        return new self("No se puede realizar el mantenimiento del equipo en el estado actual ({$estado}).", 422, 'EQUIPO_NO_ADMITE_MANTENIMIENTO');
    }
}
