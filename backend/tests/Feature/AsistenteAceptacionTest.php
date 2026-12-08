<?php

namespace Tests\Feature;

use App\Enums\PermisoAsistente;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use App\Services\Asistente\ServicioTokenAsistente;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\InteractuaConEquipos;
use Tests\TestCase;

class AsistenteAceptacionTest extends TestCase
{
    use InteractuaConEquipos, RefreshDatabase;

    private const API = '/api/v1/asistente';

    private const SOLICITUDES = self::API.'/solicitudes-alquiler';

    protected function setUp(): void
    {
        parent::setUp();
        $this->fijarHoy('2026-12-01');
    }

    private function autenticar(): void
    {
        $emitido = app(ServicioTokenAsistente::class)->emitir();
        $this->withToken($emitido['token']);
    }

    private function datos(Equipo $equipo): array
    {
        return [
            'prospecto' => ['nombre' => 'Rosa Díaz', 'documento' => '12345678', 'telefono' => '987654321', 'email' => 'rosa@example.test'],
            'inicio' => '2026-12-10', 'fin' => '2026-12-12',
            'detalles' => [['equipo_id' => $equipo->id]],
        ];
    }

    public function test_ca202_ca203_consulta_por_equipo_categoria_o_termino_desconocido(): void
    {
        $equipo = Equipo::factory()->create();
        $this->autenticar();
        $ruta = self::API.'/disponibilidad?inicio=2026-12-10&fin=2026-12-12&consulta=';
        $this->getJson($ruta.urlencode($equipo->codigo))->assertOk()->assertJsonPath('data.disponible', true);
        $this->getJson($ruta.urlencode($equipo->categoria->nombre))->assertOk()->assertJsonPath('data.cantidad_disponible', 1);
        $this->getJson($ruta.'inexistente')->assertOk()->assertJsonPath('data.encontrado', false)
            ->assertJsonPath('data.categorias.0.id', $equipo->categoria_id);
    }

    public function test_ca204_ca213_la_reserva_bloquea_la_consulta_y_el_registro_sin_revelar_datos_internos(): void
    {
        $equipo = Equipo::factory()->create();
        $this->bloquear($equipo, '2026-12-10', '2026-12-12');
        $this->autenticar();
        $this->getJson(self::API.'/disponibilidad?inicio=2026-12-10&fin=2026-12-12&consulta='.urlencode($equipo->codigo))
            ->assertOk()->assertJsonPath('data.disponible', false)->assertJsonMissingPath('data.motivos')->assertJsonMissingPath('data.cliente');
        $this->postJson(self::SOLICITUDES, $this->datos($equipo), ['Idempotency-Key' => 'intento-1'])
            ->assertConflict()->assertJsonPath('codigo', 'SIN_DISPONIBILIDAD')
            ->assertJsonMissingPath('detalles_indisponibles.0.motivos');
        $this->assertDatabaseMissing('solicitudes_alquiler', ['clave_idempotencia' => 'intento-1']);
    }

    public function test_ca205_ca206_ca207_ca208_valida_fechas_y_termino_antes_de_consultar(): void
    {
        $this->autenticar();
        $ruta = self::API.'/disponibilidad';
        $this->getJson($ruta.'?consulta=taladro&inicio=2026-12-10&fin=2026-12-09')->assertUnprocessable()->assertJsonValidationErrors('fin');
        $this->getJson($ruta.'?consulta=taladro')->assertJsonValidationErrors(['inicio', 'fin']);
        $this->getJson($ruta.'?inicio=2026-12-10&fin=2026-12-12')->assertJsonValidationErrors('consulta');
        $this->getJson($ruta)->assertJsonValidationErrors(['consulta', 'inicio', 'fin']);
    }

    public function test_ca209_ca212_ca214_registra_el_prospecto_pendiente_una_sola_vez(): void
    {
        $datos = $this->datos(Equipo::factory()->create());
        $this->autenticar();
        $cabecera = ['Idempotency-Key' => 'solicitud-primera'];
        $codigo = $this->postJson(self::SOLICITUDES, $datos, $cabecera)->assertCreated()
            ->assertJsonPath('data.estado', 'pendiente')->assertJsonPath('duplicado', false)->json('data.codigo');
        $this->postJson(self::SOLICITUDES, $datos, $cabecera)->assertOk()->assertJsonPath('duplicado', true);
        $this->postJson(self::SOLICITUDES, $datos, ['Idempotency-Key' => 'otra-clave'])->assertOk()->assertJsonPath('data.codigo', $codigo);
        $datos['fin'] = '2026-12-13';
        $this->postJson(self::SOLICITUDES, $datos, $cabecera)->assertConflict();
        $this->assertDatabaseCount('solicitudes_alquiler', 1);
        $this->assertDatabaseHas('solicitudes_alquiler', ['codigo' => $codigo, 'origen' => 'asistente', 'prospecto_email' => 'rosa@example.test', 'cliente_id' => null]);
    }

    public function test_ca215_el_encargado_revisa_el_prospecto_y_puede_crear_o_vincular_el_cliente(): void
    {
        $this->actingAs($this->encargado());
        foreach ([true, false] as $crear) {
            $solicitud = SolicitudAlquiler::factory()->create([
                'cliente_id' => null, 'origen' => 'asistente', 'prospecto_nombre' => 'Rosa Díaz',
                'prospecto_documento' => '12345678', 'prospecto_telefono' => '987654321',
            ]);
            $ruta = '/api/v1/solicitudes-alquiler/'.$solicitud->id;
            $this->getJson($ruta)->assertOk()->assertJsonPath('data.origen', 'asistente')->assertJsonPath('data.prospecto.nombre', 'Rosa Díaz');
            $datos = $crear ? ['crear_cliente' => true, 'tipo_documento' => 'dni'] : ['cliente_id' => Cliente::factory()->create()->id];
            $this->putJson($ruta.'/cliente', $datos)->assertOk();
            $this->assertNotNull($solicitud->fresh()->cliente_id);
        }
    }

    public function test_ca216_ca217_ca219_el_token_limitado_solo_accede_a_las_rutas_del_asistente(): void
    {
        $this->autenticar();
        $this->getJson(self::API.'/categorias')->assertOk();
        $this->getJson('/api/v1/usuarios')->assertForbidden();
        foreach (['solicitudes-alquiler/1/aprobar', 'alquileres', 'alquileres/1/pagos', 'alquileres/1/devoluciones', 'mantenimientos'] as $ruta) {
            $this->postJson('/api/v1/'.$ruta)->assertForbidden();
        }
        $this->patchJson('/api/v1/equipos/1/estado')->assertForbidden();
    }

    public function test_ca220_el_token_invalido_o_vencido_recibe_401(): void
    {
        $this->withToken('invalido')->getJson(self::API.'/categorias')->assertUnauthorized();
        $vencido = $this->asistente()->createToken('prueba', PermisoAsistente::valores(), now()->subDay());
        $this->withToken($vencido->plainTextToken)->getJson(self::API.'/categorias')->assertUnauthorized();
    }

    public function test_ca221_el_limite_se_aplica_por_token(): void
    {
        config(['asistente.limite_peticiones' => 1]);
        $this->autenticar();
        $this->getJson(self::API.'/categorias')->assertOk();
        $this->getJson(self::API.'/categorias')->assertTooManyRequests();
    }

    public function test_ca220_ca223_la_rotacion_invalida_el_token_anterior_y_solo_persiste_su_hash(): void
    {
        $servicio = app(ServicioTokenAsistente::class);
        $primero = $servicio->emitir(2);
        $segundo = $servicio->emitir(3);
        $guardado = $segundo['usuario']->tokens()->sole();
        [, $secreto] = explode('|', $segundo['token'], 2);
        $this->assertSame(hash('sha256', $secreto), $guardado->token);
        $this->assertSame(PermisoAsistente::valores(), $guardado->abilities);
        $this->assertTrue($guardado->expires_at->equalTo(now()->addDays(3)));
        $this->withToken($primero['token'])->getJson(self::API.'/categorias')->assertUnauthorized();
        $this->assertSame(1, $servicio->revocar());
        $this->withToken($segundo['token'])->getJson(self::API.'/categorias')->assertUnauthorized();
    }
}
