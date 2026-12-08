<?php

namespace Tests\Feature\Services\Rentals;

use App\Enums\EstadoAlquiler;
use App\Enums\EstadoIncidencia;
use App\Enums\GravedadIncidencia;
use App\Enums\TipoIncidencia;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\DetalleDevolucion;
use App\Models\DevolucionAlquiler;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\Incidencia;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Availability\ServicioDisponibilidad;
use App\Services\Rentals\ServicioDevolucion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\InteractuaConAlquileres;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioDevolucion::class)]
class DevolucionServicioTest extends TestCase
{
    use InteractuaConAlquileres;
    use RefreshDatabase;

    private ServicioDevolucion $servicio;

    private Usuario $actor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fijarHoy('2026-12-14');
        $this->servicio = $this->app->make(ServicioDevolucion::class);
        $this->actor = $this->encargado();
    }

    public function test_ca145_ca149_ca152_devuelve_en_buen_estado_libera_los_bloqueos_y_finaliza_el_alquiler(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b], 'activo');
        $datos = $this->datosDevolucion([$a, $b]);
        $datos['detalles'][0]['accesorios'] = 'Cuchara estándar';

        $devolucion = $this->servicio->registrar($alquiler, $datos, $this->actor);

        $this->assertSame('2026-12-14', $devolucion->fresh()->fecha_devolucion->toDateString());
        $this->assertSame($this->actor->id, $devolucion->registrado_por);
        $this->assertSame(2, DetalleDevolucion::query()->where('devolucion_alquiler_id', $devolucion->id)->count());
        $this->assertSame('Cuchara estándar', DetalleDevolucion::query()->whereHas('detalleAlquiler', fn ($q) => $q->where('equipo_id', $a->id))->sole()->accesorios);

        $this->assertSame('disponible', $a->fresh()->estado->value);
        $this->assertSame('disponible', $b->fresh()->estado->value);
        $this->assertSame(0, BloqueoDisponibilidad::query()->activo()->count());
        $this->assertSame(0, $alquiler->detalles()->where('estado', '<>', 'devuelto')->count());
        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->fresh()->estado);
        $this->assertNotNull($alquiler->fresh()->completado_en);
        $this->assertDatabaseCount('incidencias', 0);

        $registro = RegistroAuditoria::query()->where('accion', 'devolucion_alquiler.registrada')->sole();
        $this->assertNull($registro->valores_anteriores);
        $this->assertSame($alquiler->id, $registro->valores_nuevos['alquiler_id']);
        $this->assertSame($alquiler->codigo, $registro->valores_nuevos['codigo_alquiler']);
        $this->assertSame([$a->id, $b->id], $registro->valores_nuevos['ids_equipos']);
        $this->assertSame('finalizado', $registro->valores_nuevos['estado_alquiler']);
        $this->assertArrayNotHasKey('rental_code', $registro->valores_nuevos);
        $this->assertArrayNotHasKey('rental_status', $registro->valores_nuevos);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'devolucion_alquiler.registrada', 'entidad_id' => $devolucion->id]);
    }

    public function test_ca152_tras_devolver_el_equipo_vuelve_a_estar_disponible_en_el_periodo_del_alquiler(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo]), $this->actor);

        $this->assertSame([], $this->app->make(ServicioDisponibilidad::class)->motivosPara($equipo->fresh(), '2026-12-14', '2026-12-15'));
    }

    public function test_ca145_una_devolucion_parcial_deja_el_alquiler_activo_y_el_otro_equipo_bloqueado(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b], 'activo');

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$a]), $this->actor);

        $this->assertSame(EstadoAlquiler::Activo, $alquiler->fresh()->estado);
        $this->assertSame('alquilado', $b->fresh()->estado->value);
        $this->assertSame([$b->id], BloqueoDisponibilidad::query()->activo()->pluck('equipo_id')->all());

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$b]), $this->actor);

        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->fresh()->estado);
        $this->assertSame(2, DevolucionAlquiler::query()->where('alquiler_id', $alquiler->id)->count());
    }

    public function test_ca150_un_equipo_que_requiere_mantenimiento_pasa_a_mantenimiento_sin_incidencia(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'requiere_mantenimiento'), $this->actor);

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
        $this->assertDatabaseCount('incidencias', 0);
        $this->assertSame('Devolución: requiere mantenimiento', HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole()->motivo);
    }

    public function test_ca151_ca153_un_equipo_danado_pasa_a_danado_y_genera_una_incidencia_abierta_asociada(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'danado'), $this->actor);

        $this->assertSame('danado', $equipo->fresh()->estado->value);
        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->fresh()->estado);

        $incidencia = Incidencia::query()->sole();

        $this->assertSame(EstadoIncidencia::Abierta, $incidencia->estado);
        $this->assertSame('devolucion', $incidencia->origen);
        $this->assertSame([$equipo->id, $alquiler->id], [$incidencia->equipo_id, $incidencia->alquiler_id]);
        $this->assertSame(DetalleDevolucion::query()->sole()->id, $incidencia->detalle_devolucion_id);
        $this->assertSame([TipoIncidencia::Dano, GravedadIncidencia::Alta], [$incidencia->tipo, $incidencia->gravedad]);
        $this->assertSame('Daño: Daño en la cuchara', $incidencia->descripcion);
    }

    public function test_ca146_un_faltante_sin_dano_genera_una_incidencia_de_faltante(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $datos = $this->datosDevolucion([$equipo]);
        $datos['detalles'] = [$this->lineaDevolucion($equipo, 'danado', ['descripcion_dano' => null, 'elementos_faltantes' => 'Falta la llave de ruedas'])];

        $this->servicio->registrar($alquiler, $datos, $this->actor);

        $incidencia = Incidencia::query()->sole();

        $this->assertSame([TipoIncidencia::PiezaFaltante, GravedadIncidencia::Media], [$incidencia->tipo, $incidencia->gravedad]);
        $this->assertSame('Faltantes: Falta la llave de ruedas', $incidencia->descripcion);
        $this->assertSame('danado', $equipo->fresh()->estado->value);
    }

    public function test_ca146_un_equipo_danado_exige_la_descripcion_del_dano_o_de_los_faltantes(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $datos = $this->datosDevolucion([$equipo]);
        $datos['detalles'] = [$this->lineaDevolucion($equipo, 'danado', ['descripcion_dano' => null])];

        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $datos, $this->actor), 'detalles.0.descripcion_dano');

        $this->assertDatabaseCount('devoluciones_alquiler', 0);
        $this->assertSame('alquilado', $equipo->fresh()->estado->value);
    }

    public function test_ca149_un_equipo_en_buen_estado_no_puede_traer_danos_ni_faltantes(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        $datos = $this->datosDevolucion([$equipo]);
        $datos['detalles'] = [$this->lineaDevolucion($equipo, 'bueno', ['elementos_faltantes' => 'Falta algo'])];

        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $datos, $this->actor), 'detalles.0.resultado');
    }

    public function test_ca149_un_equipo_en_buen_estado_con_incidencias_abiertas_pasa_a_mantenimiento_y_no_a_disponible(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');
        Incidencia::factory()->create(['equipo_id' => $equipo->id]);

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo]), $this->actor);

        $this->assertSame('mantenimiento', $equipo->fresh()->estado->value);
        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->fresh()->estado);
    }

    public function test_ca147_un_equipo_ajeno_al_alquiler_se_rechaza(): void
    {
        $a = Equipo::factory()->create();
        $ajeno = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a], 'activo');

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosDevolucion([$a, $ajeno]), $this->actor), 'EQUIPO_NO_PERTENECE_ALQUILER', 422);

        $this->assertDatabaseCount('devoluciones_alquiler', 0);
        $this->assertSame('alquilado', $a->fresh()->estado->value);
    }

    public function test_ca147_un_equipo_ya_devuelto_no_se_devuelve_otra_vez(): void
    {
        $a = Equipo::factory()->create();
        $b = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$a, $b], 'activo');
        $this->servicio->registrar($alquiler, $this->datosDevolucion([$a]), $this->actor);

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosDevolucion([$a]), $this->actor), 'DETALLE_YA_DEVUELTO', 409);

        $this->assertSame(1, DevolucionAlquiler::query()->count());
    }

    public static function alquileresNoDevolvibles(): array
    {
        return [
            'pendiente de entrega' => ['pendiente'],
            'finalizado' => ['finalizado'],
            'cancelado' => ['cancelado'],
        ];
    }

    #[DataProvider('alquileresNoDevolvibles')]
    public function test_ca145_solo_se_devuelve_un_alquiler_activo(string $estado): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = match ($estado) {
            'pendiente' => $this->crearAlquiler([$equipo]),
            'finalizado' => Alquiler::factory()->finalizado()->create(),
            default => Alquiler::factory()->cancelado()->create(),
        };

        $this->assertViolacion(fn () => $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo]), $this->actor), 'ALQUILER_NO_DEVOLVIBLE', 422);
    }

    public function test_ca148_la_fecha_real_no_puede_ser_futura_ni_anterior_a_la_entrega(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'bueno', ['fecha_devolucion' => '2026-12-15']), $this->actor), 'fecha_devolucion');
        $this->assertValidacion(fn () => $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'bueno', ['fecha_devolucion' => '2026-12-09']), $this->actor), 'fecha_devolucion');

        $this->assertDatabaseCount('devoluciones_alquiler', 0);
    }

    public function test_ca148_se_puede_devolver_el_mismo_dia_de_la_entrega_y_hoy(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'bueno', ['fecha_devolucion' => '2026-12-14']), $this->actor);

        $this->assertSame(EstadoAlquiler::Finalizado, $alquiler->fresh()->estado);
    }

    public function test_ca145_la_devolucion_es_atomica_si_falla_la_auditoria(): void
    {
        $equipo = Equipo::factory()->create();
        $alquiler = $this->crearAlquiler([$equipo], 'activo');

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioDevolucion::class);

        try {
            $servicio->registrar($alquiler, $this->datosDevolucion([$equipo], 'danado'), $this->actor);

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertDatabaseCount('devoluciones_alquiler', 0);
            $this->assertDatabaseCount('incidencias', 0);
            $this->assertSame('alquilado', $equipo->fresh()->estado->value);
            $this->assertSame(EstadoAlquiler::Activo, $alquiler->fresh()->estado);
            $this->assertSame(1, BloqueoDisponibilidad::query()->activo()->count());
        }
    }
}
