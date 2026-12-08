<?php

namespace Tests\Unit;

use App\Enums\EstadoCobranza;
use App\Enums\EstadoMantenimiento;
use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Enums\TipoMantenimiento;
use App\Models\Alquiler;
use App\Models\BloqueoDisponibilidad;
use App\Models\Equipo;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use App\Models\Usuario;
use App\Services\Support\GeneradorCodigos;
use Database\Seeders\AdministradorUsuarioSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemostracionAlquileresSeeder;
use Database\Seeders\DemostracionAsistenteSeeder;
use Database\Seeders\DemostracionDatosSeeder;
use Database\Seeders\DemostracionEquipoSeeder;
use Database\Seeders\DemostracionMantenimientosPagosSeeder;
use Database\Seeders\DemostracionSolicitudesSeeder;
use Illuminate\Support\Facades\DB;
use LogicException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MantenimientosPagosTraduccionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Estas pruebas no deben abrir una conexión ni ejecutar las migraciones pendientes.
        $sinConexion = fn () => throw new LogicException('Esta prueba no debe acceder a la base de datos.');
        DB::connection()->setPdo($sinConexion)->setReadPdo($sinConexion);
    }

    public function test_las_transiciones_conservan_el_ciclo_del_mantenimiento(): void
    {
        $this->assertSame(['preventivo', 'correctivo'], TipoMantenimiento::valores());
        $this->assertSame(['programado', 'en_curso', 'completado', 'cancelado'], EstadoMantenimiento::valores());
        $this->assertTrue(EstadoMantenimiento::Programado->puedeIniciarse());
        $this->assertTrue(EstadoMantenimiento::Programado->puedeCancelarse());
        $this->assertFalse(EstadoMantenimiento::EnCurso->puedeCancelarse());
        $this->assertTrue(EstadoMantenimiento::EnCurso->puedeCompletarse());
        $this->assertFalse(EstadoMantenimiento::Programado->puedeCambiarA(EstadoMantenimiento::Completado));
        $this->assertTrue(EstadoMantenimiento::Programado->puedeCambiarA(EstadoMantenimiento::EnCurso));
        $this->assertTrue(EstadoMantenimiento::EnCurso->puedeCambiarA(EstadoMantenimiento::Completado));
        $this->assertTrue(EstadoMantenimiento::Programado->bloqueaDisponibilidad());
        $this->assertTrue(EstadoMantenimiento::EnCurso->bloqueaDisponibilidad());
        foreach ([EstadoMantenimiento::Completado, EstadoMantenimiento::Cancelado] as $final) {
            $this->assertTrue($final->esFinal());
            $this->assertFalse($final->bloqueaDisponibilidad());
            $this->assertSame([], $final->transicionesPermitidas());
        }
    }

    public function test_los_metodos_y_estados_del_pago_conservan_sus_reglas(): void
    {
        foreach (MetodoPago::cases() as $metodo) {
            $this->assertSame(in_array($metodo, [MetodoPago::Transferencia, MetodoPago::Deposito], true), $metodo->requiereReferencia());
        }
        $this->assertSame(['vigente', 'anulado'], EstadoPago::valores());
        $this->assertTrue(EstadoPago::Vigente->cuentaParaSaldo());
        $this->assertFalse(EstadoPago::Anulado->cuentaParaSaldo());
    }

    public static function casosCobranza(): array
    {
        return [
            'sin pagos' => [150000, 0, EstadoCobranza::SinPagos, 150000],
            'parcial' => [150000, 50000, EstadoCobranza::Parcial, 100000],
            'completo' => [150000, 150000, EstadoCobranza::Pagado, 0],
            'sobrepago' => [150000, 160000, EstadoCobranza::Pagado, 0],
            'sin importe' => [0, 0, EstadoCobranza::Pagado, 0],
        ];
    }

    #[DataProvider('casosCobranza')]
    public function test_la_cobranza_se_calcula_en_centimos(int $total, int $pagado, EstadoCobranza $estado, int $saldo): void
    {
        $this->assertSame($estado, EstadoCobranza::resolver($total, $pagado));
        $this->assertSame($saldo, EstadoCobranza::saldo($total, $pagado));
    }

    public function test_las_relaciones_apuntan_a_los_modelos_y_claves_en_espanol(): void
    {
        $mantenimiento = new Mantenimiento;
        $pago = new Pago;
        foreach ([
            [$mantenimiento->equipos(), Equipo::class, 'equipo_id'],
            [$mantenimiento->incidencia(), Incidencia::class, 'incidencia_id'],
            [$mantenimiento->tecnico(), Usuario::class, 'tecnico_id'],
            [$mantenimiento->creador(), Usuario::class, 'creado_por'],
            [$mantenimiento->actualizador(), Usuario::class, 'actualizado_por'],
            [$mantenimiento->cancelador(), Usuario::class, 'cancelado_por'],
            [$mantenimiento->bloqueoDisponibilidad(), BloqueoDisponibilidad::class, 'mantenimiento_id'],
            [(new BloqueoDisponibilidad)->mantenimiento(), Mantenimiento::class, 'mantenimiento_id'],
            [(new Equipo)->mantenimientos(), Mantenimiento::class, 'equipo_id'],
            [(new Incidencia)->mantenimientos(), Mantenimiento::class, 'incidencia_id'],
            [(new Alquiler)->pagos(), Pago::class, 'alquiler_id'],
            [$pago->alquiler(), Alquiler::class, 'alquiler_id'],
            [$pago->creador(), Usuario::class, 'creado_por'],
            [$pago->anulador(), Usuario::class, 'anulado_por'],
        ] as [$relacion, $clase, $clave]) {
            $this->assertInstanceOf($clase, $relacion->getRelated());
            $this->assertSame($clave, $relacion->getForeignKeyName());
        }
        $this->assertSame('mantenimientos', $mantenimiento->getTable());
        $this->assertSame('pagos', $pago->getTable());
        $this->assertSame(['programado', 'en_curso'], Mantenimiento::query()->activo()->getBindings());
        $this->assertSame(['vigente'], Pago::query()->vigente()->getBindings());
    }

    public function test_los_modelos_convierten_datos_y_protegen_campos_del_sistema(): void
    {
        $mantenimiento = new Mantenimiento(['equipo_id' => 4, 'tipo' => 'preventivo', 'fecha_inicio' => '2026-12-01', 'estado' => 'completado', 'codigo' => 'MTO-1']);
        $this->assertSame(TipoMantenimiento::Preventivo, $mantenimiento->tipo);
        $this->assertSame('2026-12-01', $mantenimiento->fecha_inicio->toDateString());
        $this->assertNull($mantenimiento->estado);
        $this->assertNull($mantenimiento->codigo);
        $mantenimiento->forceFill(['estado' => 'en_curso']);
        $this->assertSame(EstadoMantenimiento::EnCurso, $mantenimiento->estado);

        $pago = new Pago(['monto' => '123.4', 'metodo' => 'transferencia', 'fecha_pago' => '2026-12-02', 'estado' => 'anulado', 'alquiler_id' => 3, 'anulado_por' => 2]);
        $this->assertSame('123.40', $pago->monto);
        $this->assertSame(MetodoPago::Transferencia, $pago->metodo);
        $this->assertSame('2026-12-02', $pago->fecha_pago->toDateString());
        $this->assertNull($pago->estado);
        $this->assertNull($pago->alquiler_id);
        $this->assertNull($pago->anulado_por);
        $pago->forceFill(['estado' => 'vigente']);
        $this->assertSame(EstadoPago::Vigente, $pago->estado);
    }

    public function test_las_fabricas_resuelven_modelos_estados_y_relaciones(): void
    {
        $incidencia = (new Incidencia)->forceFill(['id' => 8, 'equipo_id' => 9]);
        $tecnico = (new Usuario)->forceFill(['id' => 7]);
        $mantenimiento = Mantenimiento::factory()->correctivo()->paraIncidencia($incidencia)->asignadoA($tecnico)
            ->entreFechas('2026-12-10', null)->enCurso()->make(['creado_por' => 6]);
        $this->assertInstanceOf(Mantenimiento::class, $mantenimiento);
        $this->assertSame(9, $mantenimiento->equipo_id);
        $this->assertSame(8, $mantenimiento->incidencia_id);
        $this->assertSame(7, $mantenimiento->tecnico_id);
        $this->assertSame(TipoMantenimiento::Correctivo, $mantenimiento->tipo);
        $this->assertSame(EstadoMantenimiento::EnCurso, $mantenimiento->estado);
        $this->assertNull($mantenimiento->fecha_fin);
        $this->assertNotNull($mantenimiento->iniciado_en);

        $cancelado = Mantenimiento::factory()->cancelado()->make(['equipo_id' => 9, 'creado_por' => 6, 'cancelado_por' => 7]);
        $this->assertSame(EstadoMantenimiento::Cancelado, $cancelado->estado);
        $this->assertNotNull($cancelado->cancelado_en);

        $alquiler = (new Alquiler)->forceFill(['id' => 2]);
        $pago = Pago::factory()->paraAlquiler($alquiler)->monto('150.25')->transferencia()->anulado()
            ->make(['creado_por' => 6, 'anulado_por' => 7]);
        $this->assertInstanceOf(Pago::class, $pago);
        $this->assertSame(2, $pago->alquiler_id);
        $this->assertSame('150.25', $pago->monto);
        $this->assertSame(MetodoPago::Transferencia, $pago->metodo);
        $this->assertSame(EstadoPago::Anulado, $pago->estado);
        $this->assertNotEmpty($pago->referencia);
        $this->assertNotNull($pago->anulado_en);
    }

    public function test_el_sql_de_mantenimientos_usa_las_tablas_y_estados_actuales(): void
    {
        $migracion = require database_path('migrations/2026_11_16_000001_crear_mantenimientos_tabla.php');
        $consultas = DB::connection()->pretend(fn () => $migracion->up());
        $sql = implode("\n", array_column($consultas, 'query'));
        $this->assertStringContainsString('create table "mantenimientos"', $sql);
        foreach (['equipos', 'incidencias', 'users'] as $tabla) {
            $this->assertStringContainsString('references "'.$tabla.'"', $sql);
        }
        foreach ([...TipoMantenimiento::valores(), ...EstadoMantenimiento::valores()] as $valor) {
            $this->assertStringContainsString("'{$valor}'", $sql);
        }
        $this->assertStringContainsString('CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)', $sql);
        $this->assertStringContainsString('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_mantenimientos', $sql);
        $reversion = implode("\n", array_column(DB::connection()->pretend(fn () => $migracion->down()), 'query'));
        $this->assertStringContainsString('drop table if exists "mantenimientos"', $reversion);
        $this->assertStringContainsString('DROP SEQUENCE IF EXISTS secuencia_codigos_mantenimientos', $reversion);
    }

    public function test_el_sql_de_pagos_conserva_la_proteccion_y_la_reversion(): void
    {
        $migracion = require database_path('migrations/2026_11_16_000002_crear_pagos_tabla.php');
        $sql = implode("\n", array_column(DB::connection()->pretend(fn () => $migracion->up()), 'query'));
        $this->assertStringContainsString('create table "pagos"', $sql);
        $this->assertStringContainsString('references "alquileres"', $sql);
        $this->assertStringContainsString('references "users"', $sql);
        foreach ([...MetodoPago::valores(), ...EstadoPago::valores()] as $valor) {
            $this->assertStringContainsString("'{$valor}'", $sql);
        }
        $this->assertStringContainsString('CHECK (monto > 0)', $sql);
        $this->assertStringContainsString("CHECK (metodo NOT IN ('transferencia', 'deposito') OR referencia IS NOT NULL)", $sql);
        $this->assertStringContainsString("IF OLD.estado = 'anulado'", $sql);
        $this->assertStringContainsString('NEW.alquiler_id IS DISTINCT FROM OLD.alquiler_id', $sql);
        $this->assertStringContainsString('BEFORE UPDATE OR DELETE ON pagos', $sql);
        $this->assertStringContainsString('CREATE SEQUENCE IF NOT EXISTS secuencia_codigos_pagos', $sql);
        $reversion = implode("\n", array_column(DB::connection()->pretend(fn () => $migracion->down()), 'query'));
        $this->assertStringContainsString('DROP TRIGGER IF EXISTS proteger_pagos_antes_de_modificar ON pagos', $reversion);
        $this->assertStringContainsString('DROP FUNCTION IF EXISTS proteger_pagos()', $reversion);
        $this->assertStringContainsString('DROP SEQUENCE IF EXISTS secuencia_codigos_pagos', $reversion);
    }

    public function test_el_sembrador_principal_conecta_los_sembradores_existentes(): void
    {
        $clases = [AdministradorUsuarioSeeder::class, DemostracionDatosSeeder::class, DemostracionEquipoSeeder::class,
            DemostracionSolicitudesSeeder::class, DemostracionAlquileresSeeder::class, DemostracionMantenimientosPagosSeeder::class, DemostracionAsistenteSeeder::class];
        foreach ($clases as $clase) {
            $this->assertTrue(class_exists($clase));
        }
        $sembrador = Mockery::mock(DatabaseSeeder::class)->makePartial();
        $sembrador->shouldReceive('call')->once()->with($clases);
        $sembrador->run();
    }

    public function test_los_codigos_usaran_las_nuevas_secuencias(): void
    {
        DB::shouldReceive('selectOne')->once()->with("SELECT nextval('secuencia_codigos_mantenimientos') AS value")->andReturn((object) ['value' => 12]);
        DB::shouldReceive('selectOne')->once()->with("SELECT nextval('secuencia_codigos_pagos') AS value")->andReturn((object) ['value' => 8]);
        $generador = new GeneradorCodigos;
        $this->assertSame('MTO-000012', $generador->codigoMantenimiento());
        $this->assertSame('PAG-000008', $generador->codigoPago());
    }
}
