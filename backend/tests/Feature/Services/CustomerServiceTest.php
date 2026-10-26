<?php

namespace Tests\Feature\Services;

use App\Enums\DocumentType;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Services\Customers\CustomerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Support\FailingAuditService;
use Tests\TestCase;


class CustomerServiceTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    private CustomerService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = User::factory()->rentalManager()->create();
        $this->service = $this->app->make(CustomerService::class);
    }

    
    private function data(array $override = []): array
    {
        return array_merge([
            'document_type' => 'dni',
            'document_number' => '12345678',
            'name' => 'Cliente Servicio',
            'phone' => '999111222',
        ], $override);
    }

    public function test_ca037_crea_cliente_activo_con_su_creador_y_auditoria(): void
    {
        $customer = $this->service->create($this->data(), $this->manager);

        $this->assertSame(DocumentType::Dni, $customer->document_type);
        $this->assertTrue($customer->is_active);
        $this->assertSame($this->manager->id, $customer->created_by);

        $log = AuditLog::query()->where('action', 'customer.created')->firstOrFail();
        $this->assertSame($customer->id, $log->entity_id);
        $this->assertSame('12345678', $log->new_values['document_number']);
    }


    public function test_ca038_rechaza_documento_duplicado_mediante_la_base_de_datos(): void
    {
        $this->service->create($this->data(), $this->manager);

        try {
            $this->service->create($this->data(['name' => 'Otro Cliente']), $this->manager);

            $this->fail('Debía rechazarse el documento duplicado.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('document_number', $e->errors());
        }

        $this->assertDatabaseCount('customers', 1);
    }

    public function test_ca041_actualizacion_audita_cambios_y_registra_al_editor(): void
    {
        $customer = $this->service->create($this->data(), $this->manager);
        $editor = User::factory()->admin()->create();

        $this->service->update($customer, $this->data(['name' => 'Nombre Nuevo']), $editor);

        $this->assertSame($editor->id, $customer->fresh()->updated_by);

        $log = AuditLog::query()->where('action', 'customer.updated')->firstOrFail();
        $this->assertEquals(['name' => 'Cliente Servicio'], $log->old_values);
        $this->assertEquals(['name' => 'Nombre Nuevo'], $log->new_values);
    }

    public function test_ca043_cambia_el_estado_del_cliente_y_registra_auditoria(): void
    {
        $customer = $this->service->create($this->data(), $this->manager);

        $this->service->setActive($customer, false, $this->manager);

        $this->assertFalse($customer->fresh()->is_active);

        $log = AuditLog::query()->where('action', 'customer.deactivated')->firstOrFail();
        $this->assertEquals(['is_active' => true], $log->old_values);
        $this->assertEquals(['is_active' => false], $log->new_values);
    }

}