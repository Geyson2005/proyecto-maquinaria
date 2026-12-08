<?php

namespace App\Services\Support;

use Illuminate\Support\Facades\DB;

// Obtiene el siguiente número de PostgreSQL y arma el código visible de cada operación.
class GeneradorCodigos
{
    public function codigoSolicitud(): string
    {
        return $this->siguiente('secuencia_codigos_solicitudes', 'REQ');
    }

    public function codigoReserva(): string
    {
        return $this->siguiente('secuencia_codigos_reservas', 'RES');
    }

    public function codigoAlquiler(): string
    {
        return $this->siguiente('secuencia_codigos_alquileres', 'ALQ');
    }

    public function codigoIncidencia(): string
    {
        return $this->siguiente('secuencia_codigos_incidencias', 'INC');
    }

    public function codigoMantenimiento(): string
    {
        return $this->siguiente('secuencia_codigos_mantenimientos', 'MTO');
    }

    public function codigoPago(): string
    {
        return $this->siguiente('secuencia_codigos_pagos', 'PAG');
    }

    private function siguiente(string $secuencia, string $prefijo): string
    {
        $valor = (int) DB::selectOne("SELECT nextval('{$secuencia}') AS value")->value;

        return sprintf('%s-%06d', $prefijo, $valor);
    }
}
