<?php

namespace Database\Factories;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\Alquiler;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class PagoFactory extends Factory
{
    protected $model = Pago::class;

    public function definition(): array
    {
        return [
            'codigo' => 'PAG-'.fake()->unique()->numerify('######'),
            'alquiler_id' => Alquiler::factory(),
            'monto' => 500,
            'metodo' => MetodoPago::Efectivo->value,
            'fecha_pago' => '2026-12-02',
            'referencia' => null,
            'estado' => EstadoPago::Vigente->value,
            'creado_por' => Usuario::factory(),
        ];
    }

    public function paraAlquiler(Alquiler $alquiler): static
    {
        return $this->state(fn (array $atributos) => ['alquiler_id' => $alquiler->id]);
    }

    public function monto(float|int|string $monto): static
    {
        return $this->state(fn (array $atributos) => ['monto' => $monto]);
    }

    // Completa la referencia cuando el medio de pago la exige.
    public function conMetodo(MetodoPago $metodo): static
    {
        return $this->state(fn (array $atributos) => [
            'metodo' => $metodo->value,
            'referencia' => $metodo->requiereReferencia() ? 'OP-'.fake()->numerify('######') : null,
        ]);
    }

    public function transferencia(): static
    {
        return $this->conMetodo(MetodoPago::Transferencia);
    }

    public function anulado(): static
    {
        return $this->state(fn (array $atributos) => [
            'estado' => EstadoPago::Anulado->value,
            'anulado_en' => now(),
            'anulado_por' => Usuario::factory(),
            'motivo_anulacion' => 'Registrado por error',
        ]);
    }
}
