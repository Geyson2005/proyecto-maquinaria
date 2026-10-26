<?php

namespace Tests\Feature\Acceptance;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use App\Services\Customers\CustomerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

class CustomerAcceptanceTest extends AcceptanceTestCase
{
    use RefreshDatabase;

    private const UPDATE_METHOD = 'PUT';
    private const CUSTOMERS_URL = '/api/v1/customers';

    public function test_ca042_edicion_con_documento_duplicado_conserva_el_cliente(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $customer = Customer::factory()->create([
            'document_type' => 'dni', 'document_number' => '12345678',
            'created_by' => $manager->id,
        ]);
        Customer::factory()->create([
            'document_type' => 'dni', 'document_number' => '87654321',
            'created_by' => $manager->id,
        ]);
        $original = $customer->fresh()->getRawOriginal();
        $logs = DB::table('audit_logs')->count();

        $this->actingAs($manager, 'web')
            ->json(self::UPDATE_METHOD, self::CUSTOMERS_URL.'/'.$customer->id, [
                'document_type' => 'dni', 'document_number' => '87654321',
                'name' => 'Nombre que no debe guardarse', 'phone' => '999111222',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['document_number']);

        $this->assertSame($original, $customer->fresh()->getRawOriginal());
        $this->assertSame($logs, DB::table('audit_logs')->count());
    }

    public function test_ca041_edicion_valida_permite_conservar_el_documento_propio(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $customer = Customer::factory()->create([
            'document_type' => 'dni', 'document_number' => '12345678',
            'created_by' => $manager->id,
        ]);

        $this->actingAs($manager, 'web')
            ->json(self::UPDATE_METHOD, self::CUSTOMERS_URL.'/'.$customer->id, [
                'document_type' => 'dni', 'document_number' => '12345678',
                'name' => 'Cliente Actualizado', 'phone' => '999111222',
            ])->assertSuccessful();

        $this->assertSame('Cliente Actualizado', $customer->fresh()->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.updated', 'entity_id' => $customer->id]);
    }


    public function test_ca045_reactiva_al_cliente_y_audita_el_cambio(): void
    {
        $manager = User::factory()->rentalManager()->create();
        $customer = Customer::factory()->inactive()->create(['created_by' => $manager->id]);

        $this->app->make(CustomerService::class)->setActive($customer, true, $manager);

        $this->assertTrue($customer->fresh()->is_active);
        $log = AuditLog::query()->where('action', 'customer.activated')
            ->where('entity_id', $customer->id)->sole();
        $this->assertSame($manager->id, $log->user_id);
        $this->assertSame(['is_active' => false], $log->old_values);
        $this->assertSame(['is_active' => true], $log->new_values);
    }
}
