<?php

namespace Tests\Feature\Acceptance;

use App\Models\Cliente;
use App\Models\RegistroAuditoria;
use App\Models\Usuario;
use App\Services\Customers\ServicioCliente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class AceptacionClienteTest extends AceptacionTestCase
{
    use RefreshDatabase;

    private const UPDATE_METHOD = 'PUT';

    private const CUSTOMERS_URL = '/api/v1/clientes';

    public function test_ca042_edicion_con_documento_duplicado_conserva_el_cliente(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $cliente = Cliente::factory()->create([
            'tipo_documento' => 'dni', 'numero_documento' => '12345678',
            'creado_por' => $encargado->id,
        ]);
        Cliente::factory()->create([
            'tipo_documento' => 'dni', 'numero_documento' => '87654321',
            'creado_por' => $encargado->id,
        ]);
        $original = $cliente->fresh()->getRawOriginal();
        $registros = DB::table('registros_auditoria')->count();

        $this->actingAs($encargado, 'web')
            ->json(self::UPDATE_METHOD, self::CUSTOMERS_URL.'/'.$cliente->id, [
                'tipo_documento' => 'dni', 'numero_documento' => '87654321',
                'nombre' => 'Nombre que no debe guardarse', 'telefono' => '999111222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['numero_documento']);

        $this->assertSame($original, $cliente->fresh()->getRawOriginal());
        $this->assertSame($registros, DB::table('registros_auditoria')->count());
    }

    public function test_ca041_edicion_valida_permite_conservar_el_documento_propio(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $cliente = Cliente::factory()->create([
            'tipo_documento' => 'dni', 'numero_documento' => '12345678',
            'creado_por' => $encargado->id,
        ]);

        $this->actingAs($encargado, 'web')
            ->json(self::UPDATE_METHOD, self::CUSTOMERS_URL.'/'.$cliente->id, [
                'tipo_documento' => 'dni', 'numero_documento' => '12345678',
                'nombre' => 'Cliente Actualizado', 'telefono' => '999111222',
            ])->assertSuccessful();

        $this->assertSame('Cliente Actualizado', $cliente->fresh()->nombre);
        $this->assertDatabaseHas('registros_auditoria', ['accion' => 'cliente.actualizado', 'entidad_id' => $cliente->id]);
    }

    public function test_ca045_reactiva_al_cliente_y_audita_el_cambio(): void
    {
        $encargado = Usuario::factory()->encargadoAlquileres()->create();
        $cliente = Cliente::factory()->inactivo()->create(['creado_por' => $encargado->id]);

        $this->app->make(ServicioCliente::class)->establecerActivo($cliente, true, $encargado);

        $this->assertTrue($cliente->fresh()->esta_activo);
        $registro = RegistroAuditoria::query()->where('accion', 'cliente.activated')
            ->where('entidad_id', $cliente->id)->sole();
        $this->assertSame($encargado->id, $registro->usuario_id);
        $this->assertSame(['esta_activo' => false], $registro->valores_anteriores);
        $this->assertSame(['esta_activo' => true], $registro->valores_nuevos);
    }
}
