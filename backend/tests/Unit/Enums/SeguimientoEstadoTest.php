<?php

namespace Tests\Unit\Enums;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoSeguimiento;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(EstadoSeguimiento::class)]
class SeguimientoEstadoTest extends TestCase
{
    #[DataProvider('etiquetas')]
    public function test_ca137_cada_estado_de_seguimiento_tiene_su_etiqueta(EstadoSeguimiento $estado, string $etiqueta): void
    {
        $this->assertSame($etiqueta, $estado->etiqueta());
    }

    public static function etiquetas(): array
    {
        return [
            'pendiente' => [EstadoSeguimiento::Pendiente, 'Pendiente'],
            'activo' => [EstadoSeguimiento::Activo, 'Activo'],
            'próximo a vencer' => [EstadoSeguimiento::ProximoVencer, 'Próximo a vencer'],
            'vencido' => [EstadoSeguimiento::Atrasado, 'Vencido'],
            'finalizado' => [EstadoSeguimiento::Finalizado, 'Finalizado'],
            'cancelado' => [EstadoSeguimiento::Cancelado, 'Cancelado'],
        ];
    }

    #[DataProvider('casos')]
    public function test_ca137_ca138_ca140_calcula_el_estado_de_seguimiento(
        EstadoAlquiler $estado,
        string $prevista,
        string $hoy,
        int $umbral,
        EstadoSeguimiento $esperado,
    ): void {
        $this->assertSame($esperado, EstadoSeguimiento::resolver($estado, $prevista, $hoy, $umbral));
    }

    public static function casos(): array
    {
        $hoy = '2026-12-10';

        return [
            'pendiente de entrega, aunque la fecha ya pasó' => [EstadoAlquiler::PendienteEntrega, '2026-12-01', $hoy, 2, EstadoSeguimiento::Pendiente],
            'finalizado nunca vence' => [EstadoAlquiler::Finalizado, '2026-12-01', $hoy, 2, EstadoSeguimiento::Finalizado],
            'cancelado nunca vence' => [EstadoAlquiler::Cancelado, '2026-12-01', $hoy, 2, EstadoSeguimiento::Cancelado],
            'activo con fecha lejana' => [EstadoAlquiler::Activo, '2026-12-20', $hoy, 2, EstadoSeguimiento::Activo],
            'activo a 3 días con umbral 2' => [EstadoAlquiler::Activo, '2026-12-13', $hoy, 2, EstadoSeguimiento::Activo],
            'activo a 2 días con umbral 2' => [EstadoAlquiler::Activo, '2026-12-12', $hoy, 2, EstadoSeguimiento::ProximoVencer],
            'activo que vence hoy' => [EstadoAlquiler::Activo, '2026-12-10', $hoy, 2, EstadoSeguimiento::ProximoVencer],
            'activo que venció ayer' => [EstadoAlquiler::Activo, '2026-12-09', $hoy, 2, EstadoSeguimiento::Atrasado],
            'umbral de 5 días: a 5 días' => [EstadoAlquiler::Activo, '2026-12-15', $hoy, 5, EstadoSeguimiento::ProximoVencer],
            'umbral de 5 días: a 6 días' => [EstadoAlquiler::Activo, '2026-12-16', $hoy, 5, EstadoSeguimiento::Activo],
            'cruza el fin de mes' => [EstadoAlquiler::Activo, '2027-01-01', '2026-12-30', 2, EstadoSeguimiento::ProximoVencer],
        ];
    }

    #[DataProvider('atrasos')]
    public function test_ca140_cuenta_los_dias_de_atraso(string $prevista, string $hoy, int $esperado): void
    {
        $this->assertSame($esperado, EstadoSeguimiento::diasAtraso($prevista, $hoy));
    }

    public static function atrasos(): array
    {
        return [
            'tres días de atraso' => ['2026-12-05', '2026-12-08', 3],
            'vence hoy: sin atraso' => ['2026-12-08', '2026-12-08', 0],
            'fecha futura: sin atraso' => ['2026-12-20', '2026-12-08', 0],
            'cruza el fin de mes' => ['2026-11-28', '2026-12-02', 4],
            'cruza el fin de año' => ['2026-12-30', '2027-01-02', 3],
        ];
    }
}
