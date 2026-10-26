<?php

namespace Database\Seeders;

use App\Enums\DocumentType;
use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\EquipmentCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemoDataSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        $demoPassword = config('seeding.demo_password');

        if (blank($demoPassword)) {
            throw new RuntimeException('Define SEED_DEMO_PASSWORD en backend/.env antes de ejecutar este seeder.');
        }

        $this->call(AdminUserSeeder::class);

        $admin = User::query()->where('email', config('seeding.admin.email'))->firstOrFail();

        $this->seedUsers($demoPassword);
        $this->seedCategories($admin);
        $this->seedCustomers($admin);
    }

    private function seedUsers(string $password): void
    {
        $users = [
            ['Encargado Demo', 'encargado@maquinaria.test', UserRole::RentalManager],
            ['Técnico Demo', 'tecnico@maquinaria.test', UserRole::MaintenanceTechnician],
        ];

        foreach ($users as [$name, $email, $role]) {
            if (User::query()->where('email', $email)->exists()) {
                continue;
            }

            $user = new User;
            $user->forceFill([
                'name' => $name,
                'email' => $email,
                'password' => Hash::make($password),
                'role' => $role->value,
                'is_active' => true,
            ])->save();
        }
    }

    private function seedCategories(User $admin): void
    {
        $names = [
            'Excavadoras',
            'Retroexcavadoras',
            'Compactadoras',
            'Generadores eléctricos',
            'Andamios',
            'Herramientas menores',
        ];

        foreach ($names as $name) {
            $exists = EquipmentCategory::query()
                ->whereRaw('lower(name) = ?', [mb_strtolower($name)])
                ->exists();

            if ($exists) {
                continue;
            }

            $category = new EquipmentCategory;
            $category->forceFill([
                'name' => $name,
                'is_active' => true,
                'created_by' => $admin->id,
            ])->save();
        }
    }

    private function seedCustomers(User $admin): void
    {
        $customers = [
            [DocumentType::Ruc, '20000000001', 'Constructora Demo Andina S.A.C.', '987000001', true],
            [DocumentType::Ruc, '20000000002', 'Inmobiliaria Demo Norte S.A.', '987000002', true],
            [DocumentType::Dni, '10000001', 'Juan Pérez Demo', '987000003', true],
            [DocumentType::Dni, '10000002', 'María Gómez Demo', '987000004', true],
            [DocumentType::Ce, '001000001', 'Carlos Rojas Demo', '987000005', true],
            [DocumentType::Ruc, '20000000003', 'Servicios Demo Sur E.I.R.L.', '987000006', false],
        ];

        foreach ($customers as [$type, $number, $name, $phone, $isActive]) {
            $exists = Customer::query()
                ->where('document_type', $type->value)
                ->where('document_number', $number)
                ->exists();

            if ($exists) {
                continue;
            }

            $customer = new Customer;
            $customer->forceFill([
                'document_type' => $type->value,
                'document_number' => $number,
                'name' => $name,
                'phone' => $phone,
                'is_active' => $isActive,
                'created_by' => $admin->id,
            ])->save();
        }
    }
}
