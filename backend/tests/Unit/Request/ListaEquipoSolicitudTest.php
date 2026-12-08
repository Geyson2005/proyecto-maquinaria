<?php

namespace Tests\Unit\Request;

use App\Http\Requests\Equipment\ListaEquipoSolicitud;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ValidaReglasSolicitudes;
use Tests\TestCase;

#[CoversClass(ListaEquipoSolicitud::class)]
class ListaEquipoSolicitudTest extends TestCase
{
    use ValidaReglasSolicitudes;

    #[DataProvider('filtros')]
    public function test_ca061_valida_los_filtros_del_listado_de_equipos(array $datos, array $esperados): void
    {
        $this->assertEqualsCanonicalizing($esperados, $this->camposInvalidos(ListaEquipoSolicitud::class, $datos));
    }

    public static function filtros(): array
    {
        return [
            'sin filtros' => [[], []],
            'estado válido' => [['estado' => 'mantenimiento', 'categoria_id' => 3, 'busqueda' => 'exc'], []],
            'estado desconocido' => [['estado' => 'roto'], ['estado']],
            'categoría no numérica' => [['categoria_id' => 'abc'], ['categoria_id']],
            'categoría cero' => [['categoria_id' => 0], ['categoria_id']],
            'más de 100 por página' => [['per_page' => 101], ['per_page']],
        ];
    }
}
