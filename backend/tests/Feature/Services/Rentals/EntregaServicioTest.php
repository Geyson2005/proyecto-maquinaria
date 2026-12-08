<?php

namespace Tests\Feature\Services\Rentals;

use App\Enums\CondicionEquipo;
use App\Enums\EstadoAlquiler;
use App\Enums\EstadoDetalleAlquiler;
use App\Models\Alquiler;
use App\Models\DetalleEntrega;
use App\Models\Entrega;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\Incidencia;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Rentals\ServicioEntrega;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioEntrega::class)]
class EntregaServicioTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioEntrega $servicio;

    private Usuario $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-12-12');
        $this->servicio = $this->app->make(ServicioEntrega::class);
        $this->actor = $this->encargado();
    }

    public function test_ca131_ca128_ca129_registra_la_entrega_completa_pasa_los_equipos_a_alquilado_y_el_alquiler_a_activo(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);
        $datos = $this->datosEntrega([$a, $b]);
        $datos['detalles'][1]['condicion'] = 'regular';
        $datos['detalles'][1]['observaciones'] = 'Rayones en la cabina';

        $entrega = $this->servicio->registrar($alquiler, $datos, $this->actor);

        $this->assertSame('2026-12-12', $entrega->fresh()->fecha_entrega->toDateString());
        $this->assertSame($this->actor->id, $entrega->entregado_por);
        $this->assertSame('Juan Pérez', $entrega->nombre_receptor);

        $lineaB = DetalleEntrega::query()->whereHas('detalleAlquiler', fn ($q) => $q->where('equipo_id', $b->id))->sole();
        $this->assertSame(CondicionEquipo::Regular, $lineaB->condicion);
        $this->assertSame('Rayones en la cabina', $lineaB->observaciones);

        $this->assertSame('alquilado', $a->fresh()->estado->value);
        $this->assertSame('alquilado', $b->fresh()->estado->value);
        $this->assertSame(EstadoAlquiler::Activo, $alquiler->fresh()->estado);
        $this->assertSame(0, $alquiler->detalles()->where('estado', 'pendiente_entrega')->count());
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'entrega.registrada', 'entidad_id' => $entrega->id]);
    }

    public function test_ca128_el_cambio_de_estado_del_equipo_queda_en_su_historial_con_el_alquiler_como_origen(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);

        $this->servicio->registrar($alquiler, $this->datosEntrega([$equipo]), $this->actor);

        $historial = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();

        $this->assertSame(['disponible', 'alquilado'], [$historial->estado_anterior->value, $historial->estado_nuevo->value]);
        $this->assertSame(['alquiler', $alquiler->id], [$historial->tipo_contexto, $historial->contexto_id]);
    }

    public function test_ca133_una_entrega_parcial_deja_el_alquiler_pendiente_hasta_entregar_el_resto(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);

        $this->servicio->registrar($alquiler, $this->datosEntrega([$a]), $this->actor);

        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
        $this->assertSame('alquilado', $a->fresh()->estado->value);
        $this->assertSame('disponible', $b->fresh()->estado->value);
        $this->assertSame(1, $alquiler->detalles()->where('estado', EstadoDetalleAlquiler::PendienteEntrega->value)->count());

        $this->servicio->registrar($alquiler, $this->datosEntrega([$b]), $this->actor);

        $this->assertSame(EstadoAlquiler::Activo, $alquiler->fresh()->estado);
        $this->assertSame(2, Entrega::query()->where('alquiler_id', $alquiler->id)->count());
    }

    public function test_ca132_un_equipo_ajeno_al_alquiler_se_rechaza_y_no_se_entrega_nada(): void
    {
        $a = Equipo::factory()->create();
        $ajeno = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a]);

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$a, $ajeno]), $this->actor), 'EQUIPO_NO_PERTENECE_ALQUILER', 422);

        $this->assertDatabaseCount('entregas', 0);
        $this->assertSame('disponible', $a->fresh()->estado->value);
    }

    public function test_ca134_un_equipo_ya_entregado_no_se_entrega_dos_veces(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b]);
        $this->servicio->registrar($alquiler, $this->datosEntrega([$a]), $this->actor);

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$a]), $this->actor), 'DETALLE_YA_ENTREGADO', 409);

        $this->assertSame(1, Entrega::query()->count());
    }

    public static function alquileresNoEntregables(): array
    {
        return [
            'activo' => ['activo'],
            'finalizado' => ['finalizado'],
            'cancelado' => ['cancelado'],
        ];
    }

    #[DataProvider('alquileresNoEntregables')]
    public function test_ca131_solo_se_entrega_un_alquiler_pendiente_de_entrega(string $estado): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = match ($estado) {
            'activo' => $this->crearAlquiler([$equipo], 'activo'),
            'finalizado' => Alquiler::factory()->finalizado()->create(),
            default => Alquiler::factory()->cancelado()->create(),
        };

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$equipo]), $this->actor), 'ALQUILER_NO_ENTREGABLE', 422);
    }

    public function test_ca131_la_fecha_no_puede_ser_futura_ni_anterior_al_inicio_del_alquiler(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);

        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$equipo], ['fecha_entrega' => '2026-12-13']), $this->actor), 'fecha_entrega');
        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$equipo], ['fecha_entrega' => '2026-12-09']), $this->actor), 'fecha_entrega');

        $this->assertDatabaseCount('entregas', 0);
    }

    public static function equiposNoEntregables(): array
    {
        return [
            'en mantenimiento' => ['mantenimiento'],
            'dañado' => ['danado'],
            'inactivo' => ['inactivo'],
            'con una incidencia abierta' => ['incidente'],
        ];
    }

    #[DataProvider('equiposNoEntregables')]
    public function test_ca128_un_equipo_que_no_esta_disponible_no_se_entrega(string $caso): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);

        if ($caso === 'incidente') {
            Incidencia::factory()->create(['equipo_id' => $equipo->id]);
        } else {
            $equipo->forceFill(['estado' => $caso])->save();
        }

        $datos = $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosEntrega([$equipo]), $this->actor), 'EQUIPOS_NO_ENTREGABLES', 409);

        $this->assertSame($equipo->codigo, $datos['equipos'][0]['codigo']);
        $this->assertDatabaseCount('entregas', 0);
        $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
    }

    public function test_ca131_la_entrega_es_atomica_si_falla_la_auditoria(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo]);

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioEntrega::class);

        try {
            $servicio->registrar($alquiler, $this->datosEntrega([$equipo]), $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('entregas', 0);
            $this->assertSame('disponible', $equipo->fresh()->estado->value);
            $this->assertSame(EstadoAlquiler::PendienteEntrega, $alquiler->fresh()->estado);
            $this->assertSame(1, $alquiler->detalles()->where('estado', 'pendiente_entrega')->count());
        }
    }
}
