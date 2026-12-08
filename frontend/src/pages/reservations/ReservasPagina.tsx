import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { ReservaEstadoInsignia } from "../../components/AlquilerEstadoInsignias";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaReservas } from "../../services/reservaServicio";
import type {
  ReservaListaParametros,
  ReservaEstado,
} from "../../types/alquileres";
import { formatoPeriodo } from "../../utils/fechas";
import { OPCIONES_ESTADO_RESERVA } from "../../utils/alquilerEstado";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function ReservasPagina() {
  const ubicacion = useLocation();
  const [busqueda, establecerBusqueda] = useState("");
  const [estado, establecerEstado] = useState<ReservaEstado | "">("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerA] = useState("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<ReservaListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      estado,
      desde,
      hasta,
    }),
    [pagina, diferidoBusqueda, estado, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listaReservas, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Reservas"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Reservas" }]}
        acciones={
          <>
            <Link to="/reservas/cancelaciones" className={enlaceBotonClase}>
              Historial de cancelaciones
            </Link>
            <Link to="/reservas/nuevo" className={enlaceBotonClase}>
              Nueva reserva
            </Link>
          </>
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-4">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Código o cliente"
          aria-label="Buscar reservas"
          className={campoClase(false)}
        />
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as ReservaEstado | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO_RESERVA.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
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
                <th className={claseEncabezado}>Código</th>
                <th className={claseEncabezado}>Cliente</th>
                <th className={claseEncabezado}>Solicitud</th>
                <th className={claseEncabezado}>Periodo</th>
                <th className={claseEncabezado}>Equipos</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={7} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>Cargando reservas...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron reservas.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={`${claseCelda} whitespace-nowrap font-medium`}>
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>{fila.cliente?.nombre ?? "—"}</td>
                    <td className={claseCelda}>
                      {fila.solicitud_alquiler?.codigo ?? "Directa"}
                    </td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoPeriodo(fila.fecha_inicio, fila.fecha_fin)}
                    </td>
                    <td className={claseCelda}>
                      {(fila.detalles ?? [])
                        .map((detalle) => detalle.equipos?.codigo)
                        .join(", ") || "—"}
                    </td>
                    <td className={claseCelda}>
                      <ReservaEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
                    </td>
                    <td className={claseCelda}>
                      <Link
                        to={`/reservas/${fila.id}`}
                        className={enlacePequenoClase}
                      >
                        Ver
                      </Link>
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
