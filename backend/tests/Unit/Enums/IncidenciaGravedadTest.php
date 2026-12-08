<?php

namespace Tests\Unit\Enums;

use App\Enums\GravedadIncidencia;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GravedadIncidencia::class)]
class IncidenciaGravedadTest extends TestCase
{
    public function test_ca154_define_los_cuatro_niveles(): void
    {
        $this->assertSame(['baja', 'media', 'alta', 'critica'], array_column(GravedadIncidencia::cases(), 'value'));
    }

    #[DataProvider('etiquetas')]
    public function test_ca154_cada_nivel_tiene_su_etiqueta(GravedadIncidencia $nivel, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $nivel->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'leve' => [GravedadIncidencia::Baja, 'Leve'],
            'media' => [GravedadIncidencia::Media, 'Media'],
            'alta' => [GravedadIncidencia::Alta, 'Alta'],
            'crítica' => [GravedadIncidencia::Critica, 'Crítica'],
        ];
    }
}
