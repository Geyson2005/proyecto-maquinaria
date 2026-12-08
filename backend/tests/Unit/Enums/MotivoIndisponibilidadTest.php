<?php

namespace Tests\Unit\Enums;

use App\Enums\MotivoIndisponibilidad;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MotivoIndisponibilidad::class)]
class MotivoIndisponibilidadTest extends TestCase
{
    public function test_define_los_cinco_codigos_que_devuelve_la_api(): void
    {
        $this->assertSame(
            ['RESERVADO', 'ALQUILADO', 'MANTENIMIENTO', 'DANADO', 'INACTIVO', 'INCIDENCIA_ABIERTA'],
            array_column(MotivoIndisponibilidad::cases(), 'value'),
        );
    }

    #[DataProvider('etiquetas')]
    public function test_ca078_cada_motivo_tiene_su_etiqueta_en_espanol(MotivoIndisponibilidad $motivo, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $motivo->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'reservado' => [MotivoIndisponibilidad::Reservado, 'Reservado'],
            'alquilado' => [MotivoIndisponibilidad::Alquilado, 'Alquilado'],
            'en mantenimiento' => [MotivoIndisponibilidad::Mantenimiento, 'En mantenimiento'],
            'dañado' => [MotivoIndisponibilidad::Danado, 'Dañado'],
            'inactivo' => [MotivoIndisponibilidad::Inactivo, 'Inactivo'],
        ];
    }

    public function test_se_crea_desde_su_codigo_y_rechaza_los_desconocidos(): void
    {
        $this->assertSame(MotivoIndisponibilidad::Danado, MotivoIndisponibilidad::from('DANADO'));
        $this->assertNull(MotivoIndisponibilidad::tryFrom('ROTO'));
    }
}
