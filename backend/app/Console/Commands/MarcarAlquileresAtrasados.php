<?php

namespace App\Console\Commands;

use App\Services\Rentals\ServicioSeguimientoAlquiler;
use Illuminate\Console\Command;

// Ejecuta la revisión periódica de alquileres que superaron su fecha prevista de devolución.
class MarcarAlquileresAtrasados extends Command
{
    protected $signature = 'alquileres:marcar-atrasados';

    protected $aliases = ['alquileres:mark-overdue', 'alquileres:mark-atrasado', 'rentals:mark-overdue'];

    protected $description = 'Registra los alquileres activos cuya fecha prevista de devolución ya pasó (el seguimiento se calcula al consultar).';

    public function handle(ServicioSeguimientoAlquiler $seguimiento): int
    {
        $total = $seguimiento->marcarVencidos();

        $this->info("Alquileres vencidos registrados: {$total}");

        return self::SUCCESS;
    }
}
