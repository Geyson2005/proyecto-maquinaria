<?php

namespace Tests\Feature\Services;

use App\Exceptions\ExcepcionReglaNegocio;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Categories\ServicioCategoria;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CategoriaServicioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $administracion;

    private ServicioCategoria $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->administracion = Usuario::factory()->administrador()->create();
        $this->servicio = $this->app->make(ServicioCategoria::class);
    }

    public function test_ca049_crea_categoria_activa_con_su_creador_y_auditoria(): void
    {
        $categoria = $this->servicio->crear(['nombre' => 'Excavadoras', 'descripcion' => 'Equipos de excavación'], $this->administracion);

        $this->assertTrue($categoria->esta_activo);
        $this->assertSame($this->administracion->id, $categoria->creado_por);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'categoria.creada', 'entidad_id' => $categoria->id]);
    }

    public function test_ca050_rechaza_nombre_duplicado_sin_distinguir_mayusculas_mediante_la_base_de_datos(): void
    {
        $this->servicio->crear(['nombre' => 'Excavadoras'], $this->administracion);

        try {
            $this->servicio->crear(['nombre' => 'EXCAVADORAS'], $this->administracion);

            $this->fail('Debía rechazarse el nombre duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nombre', $e->errors());
        }

        $this->assertDatabaseCount('categorias_equipos', 1);
    }

    public function test_ca052_actualizacion_audita_el_cambio_y_registra_al_editor(): void
    {
        $categoria = $this->servicio->crear(['nombre' => 'Nombre Viejo'], $this->administracion);

        $this->servicio->actualizar($categoria, ['nombre' => 'Nombre Nuevo'], $this->administracion);

        $this->assertSame($this->administracion->id, $categoria->fresh()->actualizado_por);

        $registro = RegistroAuditoria::query()->where('accion', 'categoria.actualizada')->firstOrFail();
        $this->assertEquals(['nombre' => 'Nombre Viejo'], $registro->valores_anteriores);
        $this->assertEquals(['nombre' => 'Nombre Nuevo'], $registro->valores_nuevos);
    }

    public function test_ca053_ca054_cambia_el_estado_de_la_categoria_y_registra_auditoria(): void
    {
        $categoria = $this->servicio->crear(['nombre' => 'Andamios'], $this->administracion);

        $this->servicio->establecerActivo($categoria, false, $this->administracion);

        $this->assertFalse($categoria->fresh()->esta_activo);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'categoria.deactivated', 'entidad_id' => $categoria->id]);

        $this->servicio->establecerActivo($categoria, true, $this->administracion);

        $this->assertTrue($categoria->fresh()->esta_activo);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'categoria.activated', 'entidad_id' => $categoria->id]);
    }

    public function test_ca055_rechaza_eliminar_una_categoria_en_uso(): void
    {
        $categoria = $this->servicio->crear(['nombre' => 'En uso'], $this->administracion);

        Schema::create('tmp_category_usage', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('categoria_id')->constrained('categorias_equipos')->restrictOnDelete();
        });
        DB::table('tmp_category_usage')->insert(['categoria_id' => $categoria->id]);

        try {
            $this->servicio->eliminar($categoria, $this->administracion);

            $this->fail('Debía rechazarse la eliminación de una categoría en uso.');
        } catch (ExcepcionReglaNegocio $e) {
            $this->assertSame('CATEGORIA_EN_USO', $e->render()->getData(true)['codigo']);
        }

        $this->assertDatabaseHas('categorias_equipos', ['id' => $categoria->id]);
        $this->assertDatabaseMissing('registros_auditoria', ['accion' => 'categoria.eliminada']);
    }

    public function test_ca056_elimina_categoria_sin_uso_y_conserva_sus_datos_en_auditoria(): void
    {
        $categoria = $this->servicio->crear(['nombre' => 'Temporal'], $this->administracion);

        $this->servicio->eliminar($categoria, $this->administracion);

        $this->assertDatabaseMissing('categorias_equipos', ['id' => $categoria->id]);

        $registro = RegistroAuditoria::query()->where('accion', 'categoria.eliminada')->firstOrFail();
        $this->assertSame('Temporal', $registro->valores_anteriores['nombre']);
    }
}
