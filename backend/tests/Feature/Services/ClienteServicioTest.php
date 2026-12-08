<?php

namespace Tests\Feature\Services;

use App\Enums\TipoDocumento;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Customers\ServicioCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ClienteServicioTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $encargado;

    private ServicioCliente $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->encargado = Usuario::factory()->encargadoAlquileres()->create();
        $this->servicio = $this->app->make(ServicioCliente::class);
    }

    private function datos(array $cambios = []): array
    {
        return array_merge([
            'tipo_documento' => 'dni',
            'numero_documento' => '12345678',
            'nombre' => 'Cliente Servicio',
            'telefono' => '999111222',
        ], $cambios);
    }

    public function test_ca037_crea_cliente_activo_con_su_creador_y_auditoria(): void
    {
        $cliente = $this->servicio->crear($this->datos(), $this->encargado);

        $this->assertSame(TipoDocumento::Dni, $cliente->tipo_documento);
        $this->assertTrue($cliente->esta_activo);
        $this->assertSame($this->encargado->id, $cliente->creado_por);

        $registro = RegistroAuditoria::query()->where('accion', 'cliente.creado')->firstOrFail();
        $this->assertSame($cliente->id, $registro->entidad_id);
        $this->assertSame('12345678', $registro->valores_nuevos['numero_documento']);
    }

    public function test_ca038_rechaza_documento_duplicado_mediante_la_base_de_datos(): void
    {
        $this->servicio->crear($this->datos(), $this->encargado);

        try {
            $this->servicio->crear($this->datos(['nombre' => 'Otro Cliente']), $this->encargado);

            $this->fail('Debía rechazarse el documento duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('numero_documento', $e->errors());
        }

        $this->assertDatabaseCount('clientes', 1);
    }

    public function test_ca041_actualizacion_audita_cambios_y_registra_al_editor(): void
    {
        $cliente = $this->servicio->crear($this->datos(), $this->encargado);
        $editor = Usuario::factory()->administrador()->create();

        $this->servicio->actualizar($cliente, $this->datos(['nombre' => 'Nombre Nuevo']), $editor);

        $this->assertSame($editor->id, $cliente->fresh()->actualizado_por);

        $registro = RegistroAuditoria::query()->where('accion', 'cliente.actualizado')->firstOrFail();
        $this->assertEquals(['nombre' => 'Cliente Servicio'], $registro->valores_anteriores);
        $this->assertEquals(['nombre' => 'Nombre Nuevo'], $registro->valores_nuevos);
    }

    public function test_ca043_cambia_el_estado_del_cliente_y_registra_auditoria(): void
    {
        $cliente = $this->servicio->crear($this->datos(), $this->encargado);

        $this->servicio->establecerActivo($cliente, false, $this->encargado);

        $this->assertFalse($cliente->fresh()->esta_activo);

        $registro = RegistroAuditoria::query()->where('accion', 'cliente.deactivated')->firstOrFail();
        $this->assertEquals(['esta_activo' => true], $registro->valores_anteriores);
        $this->assertEquals(['esta_activo' => false], $registro->valores_nuevos);
    }
}
