import { useMemo, useState } from "react";
import { Link } from "react-router";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaCancelaciones } from "../../services/reservaServicio";
import type { ParametrosListaCancelaciones } from "../../types/alquileres";
import { formatoPeriodo } from "../../utils/fechas";
import { formatoFechaHora } from "../../utils/formato";
import {
  tarjetaClase,
  campoClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function CancelacionesPagina() {
  const [busqueda, establecerBusqueda] = useState("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerA] = useState("");
  const [pagina, establecerPagina] = useState(1);

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<ParametrosListaCancelaciones>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      desde,
      hasta,
    }),
    [pagina, diferidoBusqueda, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listaCancelaciones, parametros);
  const filas = datos?.data ?? [];
  const tieneFiltros = diferidoBusqueda.trim() !== "" || desde !== "" || hasta !== "";

  return (
    <div>
      <PaginaEncabezado
        titulo="Historial de cancelaciones"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Reservas", to: "/reservas" },
          { etiqueta: "Cancelaciones" },
        ]}
      />

      <div className="mb-3 grid gap-2 sm:grid-cols-3">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Código, cliente o motivo"
          aria-label="Buscar cancelaciones"
          className={campoClase(false)}
        />
        <input
          type="date"
          value={desde}
          onChange={(evento) => {
            establecerDesde(evento.target.value);
            establecerPagina(1);
          }}
          aria-label="Fecha desde"
          className={campoClase(false)}
        />
        <input
          type="date"
          value={hasta}
          onChange={(evento) => {
            establecerA(evento.target.value);
            establecerPagina(1);
          }}
          aria-label="Fecha hasta"
          className={campoClase(false)}
        />
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Reserva</th>
                <th className={claseEncabezado}>Cliente</th>
                <th className={claseEncabezado}>Periodo</th>
                <th className={claseEncabezado}>Cancelada el</th>
                <th className={claseEncabezado}>Cancelada por</th>
                <th className={claseEncabezado}>Motivo</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={6} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>
                  Cargando cancelaciones...
                </TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>
                  {tieneFiltros
                    ? "No se encontraron cancelaciones con los filtros aplicados."
                    : "Aún no hay reservas canceladas."}
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={claseCelda}>
                      <Link
                        to={`/reservas/${fila.id}`}
                        className={enlacePequenoClase}
                      >
                        {fila.codigo}
                      </Link>
                    </td>
                    <td className={claseCelda}>{fila.cliente?.nombre ?? "—"}</td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoPeriodo(fila.fecha_inicio, fila.fecha_fin)}
                    </td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoFechaHora(fila.cancelado_en ?? "")}
                    </td>
                    <td className={claseCelda}>{fila.cancelador?.nombre ?? "—"}</td>
                    <td className={claseCelda}>
                      {fila.motivo_cancelacion ?? "—"}
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
        {datos && (
          <Paginacion
            meta={datos.meta}
            alPaginaCambiar={establecerPagina}
            disabled={cargando}
          />
        )}
      </div>
    </div>
  );
}
