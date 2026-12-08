<?php

namespace Database\Seeders;

use App\Enums\EstadoEquipo;
use App\Enums\EstadoSolicitud;
use App\Enums\OrigenSolicitud;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Prepara dos solicitudes de prospectos y una vinculada a un cliente registrado.
class DemostracionAsistenteSeeder extends Seeder
{
    public const CORREO = 'asistente@maquinaria.test';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionAsistenteSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        // Garantiza usuarios, clientes, equipos y categorías de demostración (es repetible).
        $this->call(DemostracionAlquileresSeeder::class);

        $asistente = $this->usuarioTecnico();
        $equipo = Equipo::query()->where('estado', EstadoEquipo::Disponible->value)->orderBy('id')->first();
        $categoria = CategoriaEquipo::query()->where('esta_activo', true)->orderBy('id')->first();
        $cliente = Cliente::query()->where('esta_activo', true)->orderBy('id')->first();

        if ($equipo === null || $categoria === null || $cliente === null) {
            $this->command?->warn('Faltan equipos, categorías o clientes para las solicitudes del asistente.');

            return;
        }

        $this->solicitud('REQ-DEMO-A1', $asistente, [
            'prospecto_nombre' => 'Marcos Ríos Paredes',
            'prospecto_documento' => '45879632',
            'prospecto_telefono' => '987123456',
            'prospecto_email' => 'marcos.rios@example.test',
        ], 10, 13, ['equipo_id' => $equipo->id, 'cantidad' => 1]);

        $this->solicitud('REQ-DEMO-A2', $asistente, [
            'prospecto_nombre' => 'Constructora Los Andes SAC',
            'prospecto_documento' => '20512345678',
            'prospecto_telefono' => '014445566',
            'prospecto_email' => null,
        ], 15, 20, ['categoria_id' => $categoria->id, 'cantidad' => 2]);

        // Ya vinculada: conserva los datos del solicitante y apunta al cliente registrado.
        $this->solicitud('REQ-DEMO-A3', $asistente, [
            'prospecto_nombre' => 'Ana Torres Díaz',
            'prospecto_documento' => '40123987',
            'prospecto_telefono' => '955667788',
            'prospecto_email' => 'ana.torres@example.test',
        ], 8, 9, ['equipo_id' => $equipo->id, 'cantidad' => 1], $cliente);
    }

    private function usuarioTecnico(): Usuario
    {
        return Usuario::query()->where('email', self::CORREO)->first()
            ?? Usuario::factory()->asistente()->create([
                'nombre' => 'Asistente virtual',
                'email' => self::CORREO,
                'password' => Str::random(64),
            ]);
    }

    private function solicitud(
        string $codigo,
        Usuario $asistente,
        array $solicitante,
        int $diasInicio,
        int $diasFin,
        array $detalle,
        ?Cliente $cliente = null,
    ): void {
        if (SolicitudAlquiler::query()->where('codigo', $codigo)->exists()) {
            return;
        }

        DB::transaction(function () use ($codigo, $asistente, $solicitante, $diasInicio, $diasFin, $detalle, $cliente): void {
            $solicitud = new SolicitudAlquiler;
            $solicitud->forceFill($solicitante + [
                'codigo' => $codigo,
                'cliente_id' => $cliente?->id,
                'inicio_solicitado' => now()->addDays($diasInicio)->toDateString(),
                'fin_solicitado' => now()->addDays($diasFin)->toDateString(),
                'estado' => EstadoSolicitud::Pendiente->value,
                'origen' => OrigenSolicitud::Asistente->value,
                'notas' => 'Solicitud registrada por el asistente virtual (demostración)',
                'clave_idempotencia' => 'demo-'.strtolower($codigo),
                'creado_por' => $asistente->id,
            ])->save();

            $solicitud->detalles()->forceCreate($detalle);
        });
    }
}
