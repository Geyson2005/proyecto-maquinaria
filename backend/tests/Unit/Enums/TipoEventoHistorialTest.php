<?php

namespace Tests\Unit\Enums;

use App\Enums\TipoEventoHistorial;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// Comprueba los tipos de movimiento del historial de un equipo y sus etiquetas.

#[CoversClass(TipoEventoHistorial::class)]
class TipoEventoHistorialTest extends TestCase
{
    public function test_ca087_define_los_cinco_tipos_de_movimiento(): void
    {
        $this->assertSame(
            ['cambio_estado', 'reserva', 'alquiler', 'devolucion', 'mantenimiento'],
            TipoEventoHistorial::valores(),
        );
    }

    #[DataProvider('etiquetas')]
    public function test_ca087_cada_tipo_tiene_su_etiqueta_en_espanol(TipoEventoHistorial $tipo, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $tipo->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'cambio de estado' => [TipoEventoHistorial::CambioEstado, 'Cambio de estado'],
            'reserva' => [TipoEventoHistorial::Reserva, 'Reserva'],
            'alquiler' => [TipoEventoHistorial::Alquiler, 'Alquiler'],
            'devolución' => [TipoEventoHistorial::Devolucion, 'Devolución'],
            'mantenimiento' => [TipoEventoHistorial::Mantenimiento, 'Mantenimiento'],
        ];
    }

    public function test_ca090_rechaza_los_tipos_desconocidos(): void
    {
        $this->assertNull(TipoEventoHistorial::tryFrom('compra'));
    }
}
