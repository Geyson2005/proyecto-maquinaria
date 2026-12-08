<?php

namespace Database\Factories;

use App\Enums\EstadoMantenimiento;
use App\Enums\TipoMantenimiento;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

class MantenimientoFactory extends Factory
{
    protected $model = Mantenimiento::class;

    public function definition(): array
    {
        return [
            'codigo' => 'MTO-'.fake()->unique()->numerify('######'),
            'equipo_id' => Equipo::factory(),
            'tipo' => TipoMantenimiento::Preventivo->value,
            'estado' => EstadoMantenimiento::Programado->value,
            'fecha_inicio' => '2026-12-01',
            'fecha_fin' => '2026-12-03',
            'descripcion' => 'Cambio de aceite y filtros',
            'creado_por' => Usuario::factory(),
        ];
    }

    public function entreFechas(string $inicio, ?string $fin): static
    {
        return $this->state(fn (array $atributos) => ['fecha_inicio' => $inicio, 'fecha_fin' => $fin]);
    }

    // Mantenimiento sin fecha de fin.
    public function sinFechaFin(): static
    {
        return $this->state(fn (array $atributos) => ['fecha_fin' => null]);
    }

    public function preventivo(): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => TipoMantenimiento::Preventivo->value]);
    }

    public function correctivo(): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => TipoMantenimiento::Correctivo->value, 'fecha_proximo_mantenimiento' => null]);
    }

    public function asignadoA(Usuario $tecnico): static
    {
        return $this->state(fn (array $atributos) => ['tecnico_id' => $tecnico->id]);
    }

    public function paraIncidencia(Incidencia $incidencia): static
    {
        return $this->state(fn (array $atributos) => ['incidencia_id' => $incidencia->id, 'equipo_id' => $incidencia->equipo_id]);
    }

    public function enCurso(): static
    {
        return $this->state(fn (array $atributos) => [
            'estado' => EstadoMantenimiento::EnCurso->value,
            'iniciado_en' => now(),
        ]);
    }

    public function completado(): static
    {
        return $this->state(fn (array $atributos) => [
            'estado' => EstadoMantenimiento::Completado->value,
            'iniciado_en' => now()->subDay(),
            'completado_en' => now(),
            'notas_cierre' => 'Mantenimiento realizado sin novedades',
        ]);
    }

    // Próxima fecha programada (solo para mantenimientos preventivos).
    public function conProximaFecha(string $fecha): static
    {
        return $this->state(fn (array $atributos) => ['tipo' => TipoMantenimiento::Preventivo->value, 'fecha_proximo_mantenimiento' => $fecha]);
    }

    public function cancelado(): static
    {
        return $this->state(fn (array $atributos) => [
            'estado' => EstadoMantenimiento::Cancelado->value,
            'cancelado_en' => now(),
            'cancelado_por' => Usuario::factory(),
            'motivo_cancelacion' => 'Cancelado en una prueba',
        ]);
    }
}
