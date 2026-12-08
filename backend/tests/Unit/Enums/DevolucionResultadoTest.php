<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoEquipo;
use App\Enums\ResultadoDevolucion;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ResultadoDevolucion::class)]
class DevolucionResultadoTest extends TestCase
{
    #[DataProvider('resultados')]
    public function test_ca149_ca150_ca151_estado_destino_etiqueta_y_efectos_de_cada_resultado(
        ResultadoDevolucion $resultado,
        string $etiqueta,
        EstadoEquipo $destino,
        bool $exigeDescripcion,
        bool $generaIncidencia,
    ): void {
        $this->assertSame($etiqueta, $resultado->etiqueta());
        $this->assertSame($destino, $resultado->estadoDestino());
        $this->assertSame($exigeDescripcion, $resultado->requiereReporteDano());
        $this->assertSame($generaIncidencia, $resultado->creaIncidencia());
    }

    public static function resultados(): array
    {
        return [
            'buen estado' => [ResultadoDevolucion::Bueno, 'Buen estado', EstadoEquipo::Disponible, false, false],
            'requiere mantenimiento' => [ResultadoDevolucion::RequiereMantenimiento, 'Requiere mantenimiento', EstadoEquipo::Mantenimiento, false, false],
            'dañado' => [ResultadoDevolucion::Danado, 'Dañado', EstadoEquipo::Danado, true, true],
        ];
    }

    public function test_ca151_solo_el_buen_estado_deja_el_equipo_disponible(): void
    {
        $disponibles = array_filter(
            ResultadoDevolucion::cases(),
            fn (ResultadoDevolucion $resultado) => $resultado->estadoDestino() === EstadoEquipo::Disponible,
        );

        $this->assertSame([ResultadoDevolucion::Bueno], array_values($disponibles));
    }
}
