<?php

namespace App\Console\Commands;

use App\Services\Asistente\ServicioTokenAsistente;
use Illuminate\Console\Command;
use RuntimeException;

class EmitirTokenAsistente extends Command
{
    protected $signature = 'asistente:emitir-token
        {--dias= : Días de vigencia (por defecto, ASISTENTE_DIAS_TOKEN)}
        {--revocar : Solo revoca el token vigente del asistente}';

    protected $description = 'Emite (o revoca) el token limitado del asistente de Botpress. El token se muestra una sola vez.';

    public function handle(ServicioTokenAsistente $tokens): int
    {
        if ($this->option('revocar')) {
            $this->info('Tokens del asistente revocados: '.$tokens->revocar());

            return self::SUCCESS;
        }

        try {
            $dias = $this->option('dias') === null ? null : (int) $this->option('dias');
            $emitido = $tokens->emitir($dias);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Token del asistente emitido para '.$emitido['usuario']->email.'. Vence el '.$emitido['vence_en']->toDateString().'.');
        $this->warn('Cópielo ahora: no se vuelve a mostrar. Guárdelo solo en las variables de configuración de Botpress; nunca en el repositorio ni en React.');
        $this->line('Token: '.$emitido['token']);

        return self::SUCCESS;
    }
}
