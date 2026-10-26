<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Categories\SaveCategoryRequest;
use App\Models\EquipmentCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;


#[CoversClass(SaveCategoryRequest::class)]
class SaveCategoryRequestTest extends TestCase
{
    use RefreshDatabase;

    
    private function failedFields(array $data): array
    {
        $request = SaveCategoryRequest::create('/api/v1/categories', 'POST', $data);
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $validator->fails();

        $fields = array_keys($validator->errors()->toArray());
        sort($fields);

        return $fields;
    }


    public function test_ca050_valida_nombre_unico_sin_distinguir_mayusculas(): void
    {
        EquipmentCategory::factory()->create(['name' => 'Excavadoras']);

        $this->assertSame(['name'], $this->failedFields(['name' => 'EXCAVADORAS']));
    }
}