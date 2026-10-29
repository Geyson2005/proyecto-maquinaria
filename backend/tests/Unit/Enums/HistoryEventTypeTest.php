<?php

namespace Tests\Unit\Enums;

use App\Enums\HistoryEventType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;


 // Comprueba los tipos de movimiento del historial de un equipo y sus etiquetas.


#[CoversClass(HistoryEventType::class)]
class HistoryEventTypeTest extends TestCase
{
    public function test_ca087_define_los_cinco_tipos_de_movimiento(): void
    {
        $this->assertSame(
            ['status_change', 'reservation', 'rental', 'return', 'maintenance'],
            HistoryEventType::values(),
        );
    }

    #[DataProvider('etiquetas')]
    public function test_ca087_cada_tipo_tiene_su_etiqueta_en_espanol(HistoryEventType $tipo, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $tipo->label());
    }

    
    public static function etiquetas(): array
    {
        return [
            'cambio de estado' => [HistoryEventType::StatusChange, 'Cambio de estado'],
            'reserva' => [HistoryEventType::Reservation, 'Reserva'],
            'alquiler' => [HistoryEventType::Rental, 'Alquiler'],
            'devolución' => [HistoryEventType::Return, 'Devolución'],
            'mantenimiento' => [HistoryEventType::Maintenance, 'Mantenimiento'],
        ];
    }

    public function test_ca090_rechaza_los_tipos_desconocidos(): void
    {
        $this->assertNull(HistoryEventType::tryFrom('compra'));
    }
}