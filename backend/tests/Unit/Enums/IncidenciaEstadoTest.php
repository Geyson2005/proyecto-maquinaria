<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoIncidencia;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EstadoIncidencia::class)]
class IncidenciaEstadoTest extends TestCase
{
    private const PERMITIDAS = [
        'abierta' => ['en_revision', 'resuelta'],
        'en_revision' => ['resuelta'],
        'resuelta' => [],
    ];

    public function test_define_los_tres_estados_de_una_incidencia(): void
    {
        $this->assertSame(['abierta', 'en_revision', 'resuelta'], EstadoIncidencia::valores());
    }

    #[DataProvider('comportamiento')]
    public function test_ca156_ca159_etiqueta_bloqueo_y_finalidad_de_cada_estado(
        EstadoIncidencia $estado,
        string $etiqueta,
        bool $bloquea,
        bool $esFinal,
    ): void {
        $this->assertSame($etiqueta, $estado->etiqueta());
        $this->assertSame($bloquea, $estado->bloqueaDisponibilidad());
        $this->assertSame($esFinal, $estado->esFinal());
    }

    public static function comportamiento(): array
    {
        return [
            'abierta' => [EstadoIncidencia::Abierta, 'Abierta', true, false],
            'en revisión' => [EstadoIncidencia::EnRevision, 'En revisión', true, false],
            'resuelta' => [EstadoIncidencia::Resuelta, 'Resuelta', false, true],
        ];
    }

    #[DataProvider('transiciones')]
    public function test_ca159_la_matriz_de_transiciones(EstadoIncidencia $origen, EstadoIncidencia $destino, bool $esperado): void
    {
        $this->assertSame($esperado, $origen->puedeCambiarA($destino));
    }

    public static function transiciones(): array
    {
        $casos = [];

        foreach (EstadoIncidencia::cases() as $origen) {
            foreach (EstadoIncidencia::cases() as $destino) {
                $casos["{$origen->value} → {$destino->value}"] = [
                    $origen,
                    $destino,
                    in_array($destino->value, self::PERMITIDAS[$origen->value], true),
                ];
            }
        }

        return $casos;
    }
}
