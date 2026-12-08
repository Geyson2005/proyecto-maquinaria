<?php

namespace Database\Seeders;

use App\Enums\RolUsuario;
use App\Enums\TipoDocumento;
use App\Models\CategoriaEquipo;
use App\Models\Cliente;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

// Carga los catálogos y clientes de ejemplo para recorrer los flujos del sistema.
class DemostracionDatosSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('DemostracionDatosSeeder solo se ejecuta en los entornos local y testing.');

            return;
        }

        $contrasenaDemostracion = config('semillas.demo_password');

        if (blank($contrasenaDemostracion)) {
            throw new RuntimeException('Define SEED_DEMO_PASSWORD en backend/.env antes de ejecutar este seeder.');
        }

        $this->call(AdministradorUsuarioSeeder::class);

        $administrador = Usuario::query()->where('email', config('semillas.admin.email'))->firstOrFail();

        $this->crearUsuarios($contrasenaDemostracion);
        $this->crearCategorias($administrador);
        $this->crearClientes($administrador);
    }

    private function crearUsuarios(string $contrasena): void
    {
        $usuarios = [
            ['Encargado Demo', 'encargado@maquinaria.test', RolUsuario::EncargadoAlquileres],
            ['Técnico Demo', 'tecnico@maquinaria.test', RolUsuario::TecnicoMantenimiento],
        ];

        foreach ($usuarios as [$nombre, $correo, $rol]) {
            if (Usuario::query()->where('email', $correo)->exists()) {
                continue;
            }

            $usuario = new Usuario;
            $usuario->forceFill([
                'nombre' => $nombre,
                'email' => $correo,
                'password' => Hash::make($contrasena),
                'rol' => $rol->value,
                'esta_activo' => true,
            ])->save();
        }
    }

    private function crearCategorias(Usuario $administrador): void
    {
        $nombres = [
            'Excavadoras',
            'Retroexcavadoras',
            'Compactadoras',
            'Generadores eléctricos',
            'Andamios',
            'Herramientas menores',
        ];

        foreach ($nombres as $nombre) {
            $existe = CategoriaEquipo::query()
                ->whereRaw('lower(nombre) = ?', [mb_strtolower($nombre)])
                ->exists();

            if ($existe) {
                continue;
            }

            $categoria = new CategoriaEquipo;
            $categoria->forceFill([
                'nombre' => $nombre,
                'esta_activo' => true,
                'creado_por' => $administrador->id,
            ])->save();
        }
    }

    private function crearClientes(Usuario $administrador): void
    {
        $clientes = [
            [TipoDocumento::Ruc, '20000000001', 'Constructora Demo Andina S.A.C.', '987000001', true],
            [TipoDocumento::Ruc, '20000000002', 'Inmobiliaria Demo Norte S.A.', '987000002', true],
            [TipoDocumento::Dni, '10000001', 'Juan Pérez Demo', '987000003', true],
            [TipoDocumento::Dni, '10000002', 'María Gómez Demo', '987000004', true],
            [TipoDocumento::Ce, '001000001', 'Carlos Rojas Demo', '987000005', true],
            [TipoDocumento::Ruc, '20000000003', 'Servicios Demo Sur E.I.R.L.', '987000006', false],
        ];

        foreach ($clientes as [$tipo, $numero, $nombre, $telefono, $estaActivo]) {
            $existe = Cliente::query()
                ->where('tipo_documento', $tipo->value)
                ->where('numero_documento', $numero)
                ->exists();

            if ($existe) {
                continue;
            }

            $cliente = new Cliente;
            $cliente->forceFill([
                'tipo_documento' => $tipo->value,
                'numero_documento' => $numero,
                'nombre' => $nombre,
                'telefono' => $telefono,
                'esta_activo' => $estaActivo,
                'creado_por' => $administrador->id,
            ])->save();
        }
    }
}
