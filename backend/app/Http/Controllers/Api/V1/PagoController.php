<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\ListarPagosSolicitud;
use App\Http\Requests\Payments\RegistrarPagoSolicitud;
use App\Http\Requests\Payments\AnularPagoSolicitud;
use App\Http\Resources\PagoRecurso;
use App\Models\Pago;
use App\Models\Alquiler;
use App\Services\Payments\ServicioPago;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PagoController extends Controller
{
    private const RELACIONES = ['alquiler:id,codigo,cliente_id,monto_total', 'alquiler.cliente:id,nombre', 'creador:id,nombre', 'anulador:id,nombre'];

    public function __construct(private readonly ServicioPago $pagos) {}

    public function index(ListarPagosSolicitud $solicitud): AnonymousResourceCollection
    {
        $busqueda = $solicitud->terminoBusqueda();

        $paginador = Pago::query()
            ->with(self::RELACIONES)
            ->when($busqueda !== null, fn ($consultaFiltro) => $consultaFiltro->where(fn ($subconsulta) => $subconsulta
                ->where('codigo', 'ilike', $busqueda)
                ->orWhere('referencia', 'ilike', $busqueda)
                ->orWhereHas('alquiler', fn ($alquiler) => $alquiler
                    ->where('codigo', 'ilike', $busqueda)
                    ->orWhereHas('cliente', fn ($cliente) => $cliente->where('nombre', 'ilike', $busqueda)))))
            ->when($solicitud->filled('alquiler_id'), fn ($consultaFiltro) => $consultaFiltro->where('alquiler_id', $solicitud->integer('alquiler_id')))
            ->when($solicitud->filled('cliente_id'), fn ($consultaFiltro) => $consultaFiltro->whereHas('alquiler', fn ($alquiler) => $alquiler->where('cliente_id', $solicitud->integer('cliente_id'))))
            ->when($solicitud->filled('metodo'), fn ($consultaFiltro) => $consultaFiltro->where('metodo', $solicitud->input('metodo')))
            ->when($solicitud->filled('estado'), fn ($consultaFiltro) => $consultaFiltro->where('estado', $solicitud->input('estado')))
            ->when($solicitud->filled('desde'), fn ($consultaFiltro) => $consultaFiltro->where('fecha_pago', '>=', $solicitud->input('desde')))
            ->when($solicitud->filled('hasta'), fn ($consultaFiltro) => $consultaFiltro->where('fecha_pago', '<=', $solicitud->input('hasta')))
            ->orderByDesc('fecha_pago')
            ->orderByDesc('id')
            ->paginate($solicitud->porPagina())
            ->withQueryString();

        return PagoRecurso::collection($paginador);
    }

    public function store(RegistrarPagoSolicitud $solicitud, Alquiler $alquiler): JsonResponse
    {
        $pago = $this->pagos->registrar($alquiler, $solicitud->validated(), $solicitud->user());

        return (new PagoRecurso($pago->load(self::RELACIONES)))
            ->additional(['resumen_alquiler' => $this->pagos->resumen($alquiler->refresh())])
            ->response()
            ->setStatusCode(201);
    }

    public function anular(AnularPagoSolicitud $solicitud, Pago $pago): JsonResponse
    {
        $anulado = $this->pagos->anular($pago, $solicitud->string('motivo')->toString(), $solicitud->user());

        return (new PagoRecurso($anulado->load(self::RELACIONES)))
            ->additional(['resumen_alquiler' => $this->pagos->resumen($anulado->alquiler)])
            ->response();
    }
}