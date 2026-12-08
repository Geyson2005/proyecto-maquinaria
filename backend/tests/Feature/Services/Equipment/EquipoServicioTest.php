<?php

namespace Tests\Feature\Services\Equipment;

use App\Enums\EstadoEquipo;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Models\HistorialEstadoEquipo;
use App\Models\RegistroAuditoria;
use App\Services\Audit\ServicioAuditoria;
use App\Services\Equipment\ServicioEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\CoversClass;
use RuntimeException;
use Tests\Support\InteractuaConEquipos;
use Tests\Support\ServicioAuditoriaFallida;
use Tests\TestCase;

#[CoversClass(ServicioEquipo::class)]
class EquipoServicioTest extends TestCase
{
    use InteractuaConEquipos;
    use RefreshDatabase;

    private ServicioEquipo $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = $this->app->make(ServicioEquipo::class);
    }

    public function test_ca057_crear_deja_el_equipo_disponible_con_su_creador_y_su_estado_inicial_en_el_historial(): void
    {
        $administracion = $this->administrador();

        $equipo = $this->servicio->crear($this->datosEquipo(), $administracion);

        $this->assertSame(EstadoEquipo::Disponible, $equipo->fresh()->estado);
        $this->assertSame($administracion->id, $equipo->creado_por);

        $historial = HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->sole();
        $this->assertNull($historial->estado_anterior);
        $this->assertSame(EstadoEquipo::Disponible, $historial->estado_nuevo);
        $this->assertSame($administracion->id, $historial->cambiado_por);
    }

    public function test_ca057_crear_normaliza_el_codigo_a_mayusculas_y_la_serie_vacia_a_nula(): void
    {
        $equipo = $this->servicio->crear($this->datosEquipo(null, ['codigo' => ' exc-777 ', 'numero_serie' => '  ']), $this->administrador());

        $this->assertSame('EXC-777', $equipo->codigo);
        $this->assertNull($equipo->fresh()->numero_serie);
    }

    public function test_ca057_crear_audita_los_valores_del_equipo(): void
    {
        $equipo = $this->servicio->crear($this->datosEquipo(), $this->administrador());

        $registro = RegistroAuditoria::query()->where('accion', 'equipo.creado')->firstOrFail();

        $this->assertSame($equipo->id, $registro->entidad_id);
        $this->assertSame('EXC-001', $registro->valores_nuevos['codigo']);
        $this->assertSame('disponible', $registro->valores_nuevos['estado']);
    }

    public function test_ca060_crear_rechaza_una_categoria_inactiva(): void
    {
        $inactiva = CategoriaEquipo::factory()->inactivo()->create();

        try {
            $this->servicio->crear($this->datosEquipo($inactiva), $this->administrador());

            $this->fail('Debía rechazarse la categoría inactiva.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('categoria_id', $e->errors());
        }

        $this->assertDatabaseCount('equipos', 0);
    }

    public function test_ca060_crear_rechaza_una_categoria_inexistente(): void
    {
        try {
            $this->servicio->crear($this->datosEquipo(null, ['categoria_id' => 999999]), $this->administrador());

            $this->fail('Debía rechazarse la categoría inexistente.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('categoria_id', $e->errors());
        }
    }

    public function test_ca058_crear_rechaza_el_codigo_duplicado_desde_la_base_de_datos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $this->servicio->crear($this->datosEquipo($categoria, ['numero_serie' => 'SN-A']), $this->administrador());

        try {
            $this->servicio->crear($this->datosEquipo($categoria, ['codigo' => 'exc-001', 'numero_serie' => 'SN-B']), $this->administrador());

            $this->fail('Debía rechazarse el código duplicado.');
        } catch (ValidationException $e) {
            $this->assertSame(['Ya existe un equipo con ese código.'], $e->errors()['codigo']);
        }

        $this->assertDatabaseCount('equipos', 1);
    }

    public function test_ca059_crear_rechaza_la_serie_duplicada_desde_la_base_de_datos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $this->servicio->crear($this->datosEquipo($categoria, ['codigo' => 'EXC-001', 'numero_serie' => 'SN-A']), $this->administrador());

        try {
            $this->servicio->crear($this->datosEquipo($categoria, ['codigo' => 'EXC-002', 'numero_serie' => 'sn-a']), $this->administrador());

            $this->fail('Debía rechazarse la serie duplicada.');
        } catch (ValidationException $e) {
            $this->assertSame(['Ya existe un equipo con ese número de serie.'], $e->errors()['numero_serie']);
        }

        $this->assertDatabaseCount('equipos', 1);
    }

    public function test_ca057_crear_es_atomico_si_falla_la_auditoria(): void
    {
        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioEquipo::class);

        try {
            $servicio->crear($this->datosEquipo(), $this->administrador());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame(0, Equipo::query()->count());
            $this->assertSame(0, HistorialEstadoEquipo::query()->count());
        }
    }

    public function test_ca063_actualizar_modifica_los_datos_audita_y_registra_quien_edita(): void
    {
        $administracion = $this->administrador();
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->servicio->crear($this->datosEquipo($categoria, ['ubicacion' => 'Patio norte']), $administracion);
        $editor = $this->administrador();

        $this->servicio->actualizar($equipo, $this->datosEquipo($categoria, ['ubicacion' => 'Patio central', 'nombre' => 'Nombre nuevo']), $editor);

        $this->assertSame($editor->id, $equipo->fresh()->actualizado_por);

        $registro = RegistroAuditoria::query()->where('accion', 'equipo.actualizado')->firstOrFail();
        $this->assertSame('Patio norte', $registro->valores_anteriores['ubicacion']);
        $this->assertSame('Patio central', $registro->valores_nuevos['ubicacion']);
        $this->assertSame('Nombre nuevo', $registro->valores_nuevos['nombre']);
    }

    public function test_ca063_actualizar_sin_cambios_no_audita_ni_registra_editor(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->servicio->crear($this->datosEquipo($categoria), $this->administrador());

        $this->servicio->actualizar($equipo, $this->datosEquipo($categoria), $this->administrador());

        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'equipo.actualizado']);
        $this->assertNull($equipo->fresh()->actualizado_por);
    }

    public function test_ca063_actualizar_nunca_cambia_el_estado_aunque_venga_en_los_datos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->servicio->crear($this->datosEquipo($categoria), $this->administrador());

        $this->servicio->actualizar($equipo, $this->datosEquipo($categoria, ['estado' => 'mantenimiento']), $this->administrador());

        $this->assertSame(EstadoEquipo::Disponible, $equipo->fresh()->estado);
        $this->assertSame(1, HistorialEstadoEquipo::query()->where('equipo_id', $equipo->id)->count());
    }

    public function test_ca060_actualizar_conserva_una_categoria_desactivada_pero_no_permite_cambiar_a_otra_inactiva(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->servicio->crear($this->datosEquipo($categoria), $this->administrador());
        $categoria->forceFill(['esta_activo' => false])->save();

        $this->servicio->actualizar($equipo, $this->datosEquipo($categoria, ['nombre' => 'Nombre nuevo']), $this->administrador());
        $this->assertSame('Nombre nuevo', $equipo->fresh()->nombre);

        $otraInactiva = CategoriaEquipo::factory()->inactivo()->create();

        try {
            $this->servicio->actualizar($equipo, $this->datosEquipo($otraInactiva), $this->administrador());

            $this->fail('Debía rechazarse la categoría inactiva.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('categoria_id', $e->errors());
        }

        $this->assertSame($categoria->id, $equipo->fresh()->categoria_id);
    }

    public function test_ca058_actualizar_rechaza_el_codigo_de_otro_equipo_desde_la_base_de_datos(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $primero = $this->servicio->crear($this->datosEquipo($categoria, ['codigo' => 'EXC-001', 'numero_serie' => 'SN-1']), $this->administrador());
        $this->servicio->crear($this->datosEquipo($categoria, ['codigo' => 'EXC-002', 'numero_serie' => 'SN-2']), $this->administrador());

        try {
            $this->servicio->actualizar($primero, $this->datosEquipo($categoria, ['codigo' => 'exc-002', 'numero_serie' => 'SN-1']), $this->administrador());

            $this->fail('Debía rechazarse el código duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('codigo', $e->errors());
        }

        $this->assertSame('EXC-001', $primero->fresh()->codigo);
    }

    public function test_ca063_actualizar_es_atomico_si_falla_la_auditoria(): void
    {
        $categoria = CategoriaEquipo::factory()->create();
        $equipo = $this->servicio->crear($this->datosEquipo($categoria, ['nombre' => 'Nombre original']), $this->administrador());

        $this->app->bind(ServicioAuditoria::class, ServicioAuditoriaFallida::class);
        $servicio = $this->app->make(ServicioEquipo::class);

        try {
            $servicio->actualizar($equipo, $this->datosEquipo($categoria, ['nombre' => 'Nombre nuevo']), $this->administrador());

            $this->fail('Debía fallar la auditoría.');
        } catch (RuntimeException) {
            $this->assertSame('Nombre original', $equipo->fresh()->nombre);
        }
    }
}
