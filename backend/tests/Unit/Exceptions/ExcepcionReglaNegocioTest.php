<?php

namespace Tests\Unit\Exceptions;

use App\Exceptions\ExcepcionReglaNegocio;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ExcepcionReglaNegocio::class)]
class ExcepcionReglaNegocioTest extends TestCase
{
    public function test_ca004_exceso_de_intentos_devuelve_429_y_cabecera_de_reintento(): void
    {
        $respuesta = ExcepcionReglaNegocio::demasiadosIntentos(30)->render();

        $this->assertSame(429, $respuesta->getStatusCode());
        $this->assertSame('DEMASIADOS_INTENTOS', $respuesta->getData(true)['codigo']);
        $this->assertSame('30', $respuesta->headers->get('Retry-After'));
        $this->assertStringContainsString('30 segundos', $respuesta->getData(true)['message']);
    }

    public function test_ca005_cuenta_desactivada_devuelve_403(): void
    {
        $respuesta = ExcepcionReglaNegocio::cuentaDesactivada()->render();

        $this->assertSame(403, $respuesta->getStatusCode());
        $this->assertSame('CUENTA_DESACTIVADA', $respuesta->getData(true)['codigo']);
        $this->assertSame('Cuenta desactivada. Contacte al administrador.', $respuesta->getData(true)['message']);
    }

    public function test_ca023_regla_del_ultimo_administrador_devuelve_422(): void
    {
        $respuesta = ExcepcionReglaNegocio::ultimoAdministrador()->render();

        $this->assertSame(422, $respuesta->getStatusCode());
        $this->assertSame('ULTIMO_ADMINISTRADOR', $respuesta->getData(true)['codigo']);
    }

    public function test_ca055_categoria_en_uso_devuelve_409(): void
    {
        $respuesta = ExcepcionReglaNegocio::categoriaEnUso()->render();

        $this->assertSame(409, $respuesta->getStatusCode());
        $this->assertSame('CATEGORIA_EN_USO', $respuesta->getData(true)['codigo']);
    }
}
