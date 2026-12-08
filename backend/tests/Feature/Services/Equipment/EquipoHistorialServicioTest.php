<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Services\Equipment\ServicioEquipo;
use App\Services\Equipment\ServicioEquipoEstado;
use App\Services\Equipment\ServicioEquipoHistorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

#[CoversClass(ServicioEquipoHistorial::class)]
class EquipoHistorialServicioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioEquipoHistorial $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        config(['maquinaria.zona_horaria' => 'America/Lima']);
        $this->servicio = $this->app->make(ServicioEquipoHistorial::class);
    }

    private function equipoConMovimientos(): Equipo
    {
        $administracion = $this->administrador();

        $this->fijarHoy('2026-11-05');
        $equipo = $this->app->make(ServicioEquipo::class)->crear($this->datosEquipo(), $administracion);
        $estados = $this->app->make(ServicioEquipoEstado::class);

        $this->fijarHoy('2026-11-10');
        $estados->cambiarEstado($equipo, EstadoEquipo::Mantenimiento, 'Cambio de aceite', $administracion);

        $this->fijarHoy('2026-11-12');
        $estados->cambiarEstado($equipo, EstadoEquipo::Disponible, null, $administracion);

        $this->fijarHoy('2026-11-15');
        $estados->cambiarEstado($equipo, EstadoEquipo::Inactivo, 'Baja del inventario', $administracion);

        return $equipo;
    }

    public function test_ca087_ordena_los_movimientos_del_mas_reciente_al_mas_antiguo(): void
    {
        $equipo = $this->equipoConMovimientos();

        $destinos = collect($this->servicio->paginar($equipo, [], 15)->items())
            ->map(fn (HistorialEstadoEquipo $h) => $h->estado_nuevo->value)
            ->all();

        $this->assertSame(['inactivo', 'disponible', 'mantenimiento', 'disponible'], $destinos);
    }

    public function test_ca087_pagina_los_resultados(): void
    {
        $equipo = $this->equipoConMovimientos();

        $pagina = $this->servicio->paginar($equipo, [], 2);

        $this->assertSame(4, $pagina->total());
        $this->assertSame(2, $pagina->lastPage());
        $this->assertCount(2, $pagina->items());
    }

    public function test_ca087_solo_incluye_los_movimientos_del_equipo_consultado(): void
    {
        $equipo = $this->equipoConMovimientos();
        $otro = Equipo::factory()->create();

        $this->assertSame(4, $this->servicio->paginar($equipo, [], 15)->total());
        $this->assertSame(0, $this->servicio->paginar($otro, [], 15)->total());
    }

    public function test_ca088_un_equipo_sin_movimientos_devuelve_una_lista_vacia(): void
    {
        $pagina = $this->servicio->paginar(Equipo::factory()->create(), [], 15);

        $this->assertSame(0, $pagina->total());
        $this->assertSame([], $pagina->items());
    }

    public function test_ca090_el_filtro_por_tipo_de_cambio_de_estado_incluye_todos_los_movimientos(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(4, $this->servicio->paginar($equipo, ['tipo' => 'cambio_estado'], 15)->total());
    }

    public static function tiposSinMovimientos(): array
    {
        return [
            'reserva' => ['reserva'],
            'alquiler' => ['alquiler'],
            'devolución' => ['devolucion'],
            'mantenimiento' => ['mantenimiento'],
        ];
    }

    #[DataProvider('tiposSinMovimientos')]
    public function test_ca090_los_tipos_que_aun_no_existen_devuelven_una_lista_vacia(string $tipo): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(0, $this->servicio->paginar($equipo, ['tipo' => $tipo], 15)->total());
    }

    public function test_ca090_los_filtros_de_fecha_usan_la_zona_horaria_del_negocio(): void
    {
        $equipo = Equipo::factory()->create();

        $this->travelTo(Carbon::parse('2026-11-13 03:00:00', 'UTC'));
        HistorialEstadoEquipo::create([
            'equipo_id' => $equipo->id,
            'estado_nuevo' => 'disponible',
            'cambiado_por' => $equipo->creado_por,
        ]);

        $deLima12 = $this->servicio->paginar($equipo, ['desde' => '2026-11-12', 'hasta' => '2026-11-12'], 15);
        $deLima13 = $this->servicio->paginar($equipo, ['desde' => '2026-11-13', 'hasta' => '2026-11-13'], 15);

        $this->assertSame(1, $deLima12->total());
        $this->assertSame(0, $deLima13->total());
    }

    public function test_ca090_el_rango_de_fechas_solo_muestra_los_movimientos_de_esos_dias(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame(1, $this->servicio->paginar($equipo, ['desde' => '2026-11-10', 'hasta' => '2026-11-10'], 15)->total());
        $this->assertSame(2, $this->servicio->paginar($equipo, ['desde' => '2026-11-10', 'hasta' => '2026-11-12'], 15)->total());
        $this->assertSame(1, $this->servicio->paginar($equipo, ['desde' => '2026-11-13'], 15)->total());
        $this->assertSame(1, $this->servicio->paginar($equipo, ['hasta' => '2026-11-07'], 15)->total());
    }

    public function test_ca089_un_equipo_inactivo_conserva_su_historial_completo(): void
    {
        $equipo = $this->equipoConMovimientos();

        $this->assertSame('inactivo', $equipo->fresh()->estado->value);
        $this->assertSame(4, $this->servicio->paginar($equipo, [], 15)->total());
    }

    public function test_ca087_carga_el_usuario_que_hizo_el_cambio_sin_consultas_adicionales(): void
    {
        $equipo = $this->equipoConMovimientos();

        foreach ($this->servicio->paginar($equipo, [], 15)->items() as $movimiento) {
            $this->assertTrue($movimiento->relationLoaded('responsableCambio'));
        }
    }
}
