<?php

namespace App\Services\Asistente;

use App\Enums\EstadoEquipo;
use App\Models\CategoriaEquipo;
use App\Models\Equipo;
use App\Services\Availability\ServicioDisponibilidad;
use Illuminate\Support\Collection;

class ServicioCatalogoAsistente
{
    public function __construct(private readonly ServicioDisponibilidad $disponibilidad) {}

    public function categorias(): array
    {
        return CategoriaEquipo::query()
            ->where('esta_activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre'])
            ->map(fn (CategoriaEquipo $categoria) => ['id' => $categoria->id, 'nombre' => $categoria->nombre])
            ->all();
    }

    public function disponibilidad(string $termino, string $inicio, string $fin): array
    {
        $termino = trim($termino);
        $patron = '%'.addcslashes($termino, '%_\\').'%';
        $limite = max(1, (int) config('asistente.maximo_opciones'));

        $categorias = CategoriaEquipo::query()
            ->where('esta_activo', true)
            ->where('nombre', 'ilike', $patron)
            ->orderBy('nombre')
            ->limit($limite + 1)
            ->get();

        if ($categorias->isNotEmpty()) {
            $exacta = $categorias->first(fn (CategoriaEquipo $categoria) => mb_strtolower($categoria->nombre) === mb_strtolower($termino));
            $elegido = $exacta ?? ($categorias->count() === 1 ? $categorias->first() : null);

            return $elegido !== null
                ? $this->paraCategoria($elegido, $termino, $inicio, $fin)
                : $this->ambiguo('categoria', $categorias->take($limite)->map(fn (CategoriaEquipo $categoria) => ['id' => $categoria->id, 'nombre' => $categoria->nombre])->all(), $termino);
        }

        $equipos = Equipo::query()
            ->with('categoria:id,nombre')
            ->where('estado', '<>', EstadoEquipo::Inactivo->value)
            ->where(fn ($consulta) => $consulta
                ->whereRaw('lower(codigo) = ?', [mb_strtolower($termino)])
                ->orWhere('codigo', 'ilike', $patron)
                ->orWhere('nombre', 'ilike', $patron)
                ->orWhere('marca', 'ilike', $patron)
                ->orWhere('modelo', 'ilike', $patron))
            ->orderBy('codigo')
            ->limit($limite + 1)
            ->get();

        if ($equipos->isEmpty()) {
            return [
                'encontrado' => false,
                'ambiguo' => false,
                'consulta' => $termino,
                'message' => 'No encontré ese equipo ni esa categoría.',
                'categorias' => $this->categorias(),
            ];
        }

        $exacta = $equipos->first(fn (Equipo $detalle) => mb_strtolower($detalle->codigo) === mb_strtolower($termino));
        $elegido = $exacta ?? ($equipos->count() === 1 ? $equipos->first() : null);

        return $elegido !== null
            ? $this->paraEquipo($elegido, $termino, $inicio, $fin)
            : $this->ambiguo('equipos', $equipos->take($limite)->map(fn (Equipo $detalle) => ['id' => $detalle->id, 'codigo' => $detalle->codigo, 'nombre' => $detalle->nombre])->all(), $termino);
    }

    private function paraCategoria(CategoriaEquipo $categoria, string $termino, string $inicio, string $fin): array
    {
        $pagina = $this->disponibilidad->consultar($inicio, $fin, ['categoria_id' => $categoria->id, 'disponibilidad' => 'disponible'], 50);

        return [
            'encontrado' => true,
            'ambiguo' => false,
            'coincidencia' => 'categoria',
            'consulta' => $termino,
            'periodo' => ['inicio' => $inicio, 'fin' => $fin],
            'categoria' => ['id' => $categoria->id, 'nombre' => $categoria->nombre],
            'disponible' => $pagina->total() > 0,
            'cantidad_disponible' => $pagina->total(),
            'ejemplos' => $this->ejemplos(collect($pagina->items())),
            'message' => $pagina->total() > 0
                ? "Hay {$pagina->total()} equipo(s) disponible(s) en esas fechas."
                : 'No hay equipos disponibles de esa categoría en esas fechas.',
        ];
    }

    private function paraEquipo(Equipo $equipos, string $termino, string $inicio, string $fin): array
    {
        $disponible = (bool) $this->disponibilidad->paraEquipo($equipos, $inicio, $fin)['disponible'];
        $alternativas = [];

        if (! $disponible && $equipos->categoria_id !== null) {
            $pagina = $this->disponibilidad->consultar($inicio, $fin, ['categoria_id' => $equipos->categoria_id, 'disponibilidad' => 'disponible'], 4);
            $alternativas = $this->ejemplos(collect($pagina->items())->reject(fn (array $fila) => $fila['equipos']['id'] === $equipos->id));
        }

        return [
            'encontrado' => true,
            'ambiguo' => false,
            'coincidencia' => 'equipos',
            'consulta' => $termino,
            'periodo' => ['inicio' => $inicio, 'fin' => $fin],
            'equipos' => [
                'id' => $equipos->id,
                'codigo' => $equipos->codigo,
                'nombre' => $equipos->nombre,
                'categoria' => $equipos->categoria?->nombre,
            ],
            'disponible' => $disponible,
            'alternativas' => $alternativas,
            'message' => $disponible ? 'Disponible en esas fechas.' : 'No disponible en esas fechas.',
        ];
    }

    private function ambiguo(string $coincidencia, array $opciones, string $termino): array
    {
        return [
            'encontrado' => true,
            'ambiguo' => true,
            'coincidencia' => $coincidencia,
            'consulta' => $termino,
            'opciones' => $opciones,
            'message' => 'Encontré varias coincidencias. ¿Cuál de estas opciones busca?',
        ];
    }

    private function ejemplos(Collection $filas): array
    {
        return $filas->take(3)->map(fn (array $fila) => [
            'id' => $fila['equipos']['id'],
            'codigo' => $fila['equipos']['codigo'],
            'nombre' => $fila['equipos']['nombre'],
        ])->values()->all();
    }
}
