<?php

namespace App\Providers;

use App\Models\Alquiler;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use App\Models\RegistroAuditoria;
use App\Models\Reserva;
use App\Models\SolicitudAlquiler;
use App\Models\Usuario;
use App\Policies\AlquilerPolicy;
use App\Policies\CategoriaEquipoPolicy;
use App\Policies\ClientePolicy;
use App\Policies\EquipoPolicy;
use App\Policies\IncidenciaPolicy;
use App\Policies\MantenimientoPolicy;
use App\Policies\PagoPolicy;
use App\Policies\RegistroAuditoriaPolicy;
use App\Policies\ReservaPolicy;
use App\Policies\SolicitudAlquilerPolicy;
use App\Policies\UsuarioPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

// Relaciona cada modelo con la política que decide quién puede realizar sus operaciones.
class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Alquiler::class, AlquilerPolicy::class);
        Gate::policy(CategoriaEquipo::class, CategoriaEquipoPolicy::class);
        Gate::policy(Cliente::class, ClientePolicy::class);
        Gate::policy(Equipo::class, EquipoPolicy::class);
        Gate::policy(Incidencia::class, IncidenciaPolicy::class);
        Gate::policy(Mantenimiento::class, MantenimientoPolicy::class);
        Gate::policy(Pago::class, PagoPolicy::class);
        Gate::policy(RegistroAuditoria::class, RegistroAuditoriaPolicy::class);
        Gate::policy(Reserva::class, ReservaPolicy::class);
        Gate::policy(SolicitudAlquiler::class, SolicitudAlquilerPolicy::class);
        Gate::policy(Usuario::class, UsuarioPolicy::class);
    }
}
