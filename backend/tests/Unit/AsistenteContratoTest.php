<?php

namespace Tests\Unit;

use App\Enums\PermisoAsistente;
use App\Exceptions\ExcepcionReglaAsistente;
use App\Http\Controllers\Api\V1\AsistenteController;
use App\Http\Controllers\Api\V1\VincularClienteSolicitudController;
use App\Http\Middleware\ExigirTokenAccesoCompleto;
use App\Http\Requests\Asistente\ConsultarDisponibilidadAsistenteSolicitud;
use App\Http\Requests\Asistente\RegistrarSolicitudAsistenteSolicitud;
use App\Http\Requests\Asistente\SolicitudAsistente;
use App\Http\Requests\RentalRequests\VincularClienteSolicitud;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Services\Asistente\ServicioCatalogoAsistente;
use App\Services\Asistente\ServicioSolicitudAsistente;
use App\Services\Asistente\ServicioTokenAsistente;
use App\Services\RentalRequests\ServicioVinculacionClienteSolicitud;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\RateLimiter;
use Mockery;
use Tests\TestCase;

class AsistenteContratoTest extends TestCase
{
    public function test_ca219_el_permiso_para_consultar_o_registrar_no_incluye_acceso_completo(): void
    {
        $this->assertSame(['asistente:disponibilidad', 'asistente:solicitudes'], PermisoAsistente::valores());
        $respuesta = new Response;
        $this->assertSame($respuesta, (new ExigirTokenAccesoCompleto)->handle(new Request, fn () => $respuesta));
        $this->assertFalse((new SolicitudAsistente)->authorize());
    }

    public function test_ca205_ca209_exige_periodo_datos_del_solicitante_y_clave_de_idempotencia(): void
    {
        $consulta = new ConsultarDisponibilidadAsistenteSolicitud;
        $this->assertContains('after_or_equal:inicio', $consulta->rules()['fin']);
        $registro = new RegistrarSolicitudAsistenteSolicitud;
        foreach (['prospecto.nombre', 'prospecto.documento', 'prospecto.telefono', 'detalles', 'clave_idempotencia'] as $campo) {
            $this->assertContains('required', $registro->rules()[$campo]);
        }
    }

    public function test_ca213_ca214_las_excepciones_distinguen_conflicto_de_stock_y_clave_reutilizada(): void
    {
        $detalle = [['nombre' => 'Taladro', 'disponible' => 0]];
        $respuesta = ExcepcionReglaAsistente::sinDisponibilidad($detalle)->render();
        $this->assertSame(409, $respuesta->getStatusCode());
        $this->assertSame($detalle, $respuesta->getData(true)['detalles_indisponibles']);
        $this->assertSame('CLAVE_IDEMPOTENCIA_REUTILIZADA', ExcepcionReglaAsistente::claveReutilizada()->render()->getData(true)['codigo']);
    }

    public function test_ca220_el_comando_de_revocacion_delega_en_el_servicio_sin_emitir_otro_token(): void
    {
        $servicio = Mockery::mock(ServicioTokenAsistente::class);
        $servicio->shouldReceive('revocar')->once()->andReturn(1);
        $this->app->instance(ServicioTokenAsistente::class, $servicio);
        $this->assertSame(0, Artisan::call('asistente:emitir-token', ['--revocar' => true]));
        $this->assertStringContainsString('revocados: 1', Artisan::output());
    }

    public function test_ca202_el_controlador_entrega_el_resultado_del_catalogo_para_el_periodo_solicitado(): void
    {
        $catalogo = Mockery::mock(ServicioCatalogoAsistente::class);
        $catalogo->shouldReceive('disponibilidad')->once()->with('Taladro', '2026-12-10', '2026-12-15')
            ->andReturn(['disponible' => true]);
        $controlador = new AsistenteController($catalogo, Mockery::mock(ServicioSolicitudAsistente::class));
        $consulta = ConsultarDisponibilidadAsistenteSolicitud::create('/', 'GET', [
            'consulta' => 'Taladro', 'inicio' => '2026-12-10', 'fin' => '2026-12-15',
        ]);
        $this->assertSame(['data' => ['disponible' => true]], $controlador->disponibilidad($consulta)->getData(true));
    }

    public function test_ca215_la_vinculacion_usa_el_cliente_validado_y_el_usuario_interno(): void
    {
        $usuario = new Usuario;
        $solicitud = Mockery::mock(SolicitudAlquiler::class)->makePartial();
        $solicitud->shouldReceive('load')->once()->andReturnSelf();
        $formulario = Mockery::mock(VincularClienteSolicitud::class);
        $formulario->shouldReceive('validated')->andReturn(['cliente_id' => 8]);
        $formulario->shouldReceive('user')->andReturn($usuario);
        $servicio = Mockery::mock(ServicioVinculacionClienteSolicitud::class);
        $servicio->shouldReceive('vincular')->once()->with($solicitud, ['cliente_id' => 8], $usuario)->andReturn($solicitud);
        $respuesta = (new VincularClienteSolicitudController($servicio))($formulario, $solicitud);
        $this->assertSame($solicitud, $respuesta->resource);
    }

    public function test_ca218_laravel_ofrece_al_asistente_solo_catalogo_disponibilidad_y_registro(): void
    {
        $rutas = [];
        foreach (app('router')->getRoutes() as $ruta) {
            if (str_starts_with($ruta->uri(), 'api/v1/asistente/')) {
                $this->assertContains('auth:sanctum', $ruta->gatherMiddleware());
                $rutas[] = $ruta->methods()[0].' '.$ruta->uri();
            }
        }
        $this->assertEqualsCanonicalizing([
            'GET api/v1/asistente/categorias', 'GET api/v1/asistente/disponibilidad',
            'POST api/v1/asistente/solicitudes-alquiler',
        ], $rutas);
    }

    public function test_ca221_el_proveedor_respeta_el_limite_configurado(): void
    {
        config(['asistente.limite_peticiones' => 7]);
        $limite = RateLimiter::limiter('asistente')(Request::create('/'));
        $this->assertSame(7, $limite->maxAttempts);
        $this->assertSame(60, $limite->decaySeconds);
    }
}
