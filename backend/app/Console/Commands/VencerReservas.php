<?php

namespace App\Console\Commands;

use App\Services\Reservations\ServicioReserva;
use Illuminate\Console\Command;

// Ejecuta la liberación de las reservas cuyo plazo de vigencia ya terminó.
class VencerReservas extends Command
{
    protected $signature = 'reservas:vencer';

    protected $aliases = ['reservas:expire', 'reservations:expire'];

    protected $description = 'Marca como vencidas las reservas activas cuya fecha de vencimiento ya pasó y libera su disponibilidad.';

    public function handle(ServicioReserva $reservas): int
    {
        $total = $reservas->vencerReservas();

        $this->info("Reservas vencidas: {$total}");

        return self::SUCCESS;
    }
}
