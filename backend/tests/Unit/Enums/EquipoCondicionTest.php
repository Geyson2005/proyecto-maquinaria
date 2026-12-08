<?php

namespace Tests\Unit\Enums;

use App\Enums\CondicionEquipo;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CondicionEquipo::class)]
class EquipoCondicionTest extends TestCase
{
    public function test_ca131_define_las_tres_condiciones(): void
    {
        $this->assertSame(['bueno', 'regular', 'malo'], array_column(CondicionEquipo::cases(), 'value'));
    }

    public function test_ca131_cada_condicion_tiene_su_etiqueta_en_espanol(): void
    {
        $this->assertSame('Buena', CondicionEquipo::Bueno->etiqueta());
        $this->assertSame('Regular', CondicionEquipo::Regular->etiqueta());
        $this->assertSame('Deficiente', CondicionEquipo::Malo->etiqueta());
    }

    public function test_rechaza_las_condiciones_desconocidas(): void
    {
        $this->assertNull(CondicionEquipo::tryFrom('excelente'));
    }
}
