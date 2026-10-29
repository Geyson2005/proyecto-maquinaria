<?php

namespace Tests\Unit\Enums;

use App\Enums\UnavailabilityReason;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;


#[CoversClass(UnavailabilityReason::class)]
class UnavailabilityReasonTest extends TestCase
{
    public function test_define_los_cinco_codigos_que_devuelve_la_api(): void
    {
        $this->assertSame(
            ['RESERVED', 'RENTED', 'MAINTENANCE', 'DAMAGED', 'INACTIVE'],
            array_column(UnavailabilityReason::cases(), 'value'),
        );
    }

    #[DataProvider('etiquetas')]
    public function test_ca078_cada_motivo_tiene_su_etiqueta_en_espanol(UnavailabilityReason $motivo, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $motivo->label());
    }

    
    public static function etiquetas(): array
    {
        return [
            'reservado' => [UnavailabilityReason::Reserved, 'Reservado'],
            'alquilado' => [UnavailabilityReason::Rented, 'Alquilado'],
            'en mantenimiento' => [UnavailabilityReason::Maintenance, 'En mantenimiento'],
            'dañado' => [UnavailabilityReason::Damaged, 'Dañado'],
            'inactivo' => [UnavailabilityReason::Inactive, 'Inactivo'],
        ];
    }

    public function test_se_crea_desde_su_codigo_y_rechaza_los_desconocidos(): void
    {
        $this->assertSame(UnavailabilityReason::Damaged, UnavailabilityReason::from('DAMAGED'));
        $this->assertNull(UnavailabilityReason::tryFrom('ROTO'));
    }
}