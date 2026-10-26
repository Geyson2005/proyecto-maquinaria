<?php

namespace Tests\Unit\Exceptions;

use App\Exceptions\BusinessRuleException;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(BusinessRuleException::class)]
class BusinessRuleExceptionTest extends TestCase
{

    public function test_ca004_exceso_de_intentos_devuelve_429_y_cabecera_de_reintento(): void
    {
        $response = BusinessRuleException::tooManyAttempts(30)->render();

        $this->assertSame(429, $response->getStatusCode());
        $this->assertSame('TOO_MANY_ATTEMPTS', $response->getData(true)['code']);
        $this->assertSame('30', $response->headers->get('Retry-After'));
        $this->assertStringContainsString('30 segundos', $response->getData(true)['message']);
    }

    public function test_ca005_cuenta_desactivada_devuelve_403(): void
    {
        $response = BusinessRuleException::accountDisabled()->render();

        $this->assertSame(403, $response->getStatusCode());
        $this->assertSame('ACCOUNT_DISABLED', $response->getData(true)['code']);
        $this->assertSame('Cuenta desactivada. Contacte al administrador.', $response->getData(true)['message']);
    }

    public function test_ca023_regla_del_ultimo_administrador_devuelve_422(): void
    {
        $response = BusinessRuleException::lastAdministrator()->render();

        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('LAST_ADMINISTRATOR', $response->getData(true)['code']);
    }

    public function test_ca055_categoria_en_uso_devuelve_409(): void
    {
        $response = BusinessRuleException::categoryInUse()->render();

        $this->assertSame(409, $response->getStatusCode());
        $this->assertSame('CATEGORY_IN_USE', $response->getData(true)['code']);
    }

    
}