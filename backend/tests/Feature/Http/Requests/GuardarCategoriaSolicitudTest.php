<?php

namespace Tests\Feature\Http\Requests;

use App\Http\Requests\Categories\GuardarCategoriaSolicitud;
use App\Models\CategoriaEquipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(GuardarCategoriaSolicitud::class)]
class GuardarCategoriaSolicitudTest extends TestCase
{
    use RefreshDatabase;

    private function failedFields(array $datos): array
    {
        $solicitud = GuardarCategoriaSolicitud::create('/api/v1/categorias', 'POST', $datos);
        $validador = Validator::make($datos, $solicitud->rules(), $solicitud->messages());
        $validador->fails();

        $fields = array_keys($validador->errors()->toArray());
        sort($fields);

        return $fields;
    }

    public function test_ca050_valida_nombre_unico_sin_distinguir_mayusculas(): void
    {
        CategoriaEquipo::factory()->create(['nombre' => 'Excavadoras']);

        $this->assertEqualsCanonicalizing(['nombre'], $this->failedFields(['nombre' => 'EXCAVADORAS']));
    }
}
