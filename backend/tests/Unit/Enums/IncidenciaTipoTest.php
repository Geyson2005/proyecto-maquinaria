<?php

namespace Tests\Unit\Enums;

use App\Enums\TipoIncidencia;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TipoIncidencia::class)]
class IncidenciaTipoTest extends TestCase
{
    public function test_ca154_define_los_cuatro_tipos(): void
    {
        $this->assertSame(['dano', 'pieza_faltante', 'falla_funcionamiento', 'otro'], array_column(TipoIncidencia::cases(), 'value'));
    }

    #[DataProvider('etiquetas')]
    public function test_ca154_cada_tipo_tiene_su_etiqueta(TipoIncidencia $tipo, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $tipo->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'daño' => [TipoIncidencia::Dano, 'Daño'],
            'faltante' => [TipoIncidencia::PiezaFaltante, 'Faltante'],
            'falla de funcionamiento' => [TipoIncidencia::FallaFuncionamiento, 'Falla de funcionamiento'],
            'otro' => [TipoIncidencia::Otro, 'Otro'],
        ];
    }
}
