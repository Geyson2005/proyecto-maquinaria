import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { SolicitudEstadoInsignia } from "../../components/AlquilerEstadoInsignias";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaAlquilerSolicitudes } from "../../services/alquilerSolicitudServicio";
import type {
  AlquilerSolicitudListaParametros,
  SolicitudOrigen,
  SolicitudEstado,
} from "../../types/alquileres";
import { formatoPeriodo } from "../../utils/fechas";
import {
  OPCIONES_ESTADO_SOLICITUD,
  solicitanteEtiqueta,
  resumirDetalles,
} from "../../utils/alquilerEstado";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function AlquilerSolicitudesPagina() {
  const ubicacion = useLocation();
  const [busqueda, establecerBusqueda] = useState("");
  const [estado, establecerEstado] = useState<SolicitudEstado | "">("");
  const [origen, establecerOrigen] = useState<SolicitudOrigen | "">("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerA] = useState("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<AlquilerSolicitudListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      estado,
      origen,
      desde,
      hasta,
    }),
    [pagina, diferidoBusqueda, estado, origen, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listaAlquilerSolicitudes, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Solicitudes de alquiler"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Solicitudes" }]}
        acciones={
          <Link to="/solicitudes-alquiler/nuevo" className={enlaceBotonClase}>
            Nueva solicitud
          </Link>
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-5">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Código o cliente"
          aria-label="Buscar solicitudes"
          className={`${campoClase(false)} sm:col-span-2`}
        />
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as SolicitudEstado | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO_SOLICITUD.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={origen}
          onChange={(evento) => {
            establecerOrigen(evento.target.value as SolicitudOrigen | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por origen"
          className={campoClase(false)}
        >
          <option value="">Todos los orígenes</option>
          <option value="internal">Interno</option>
          <option value="assistant">Asistente</option>
        </select>
        <div className="flex gap-2">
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
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Código</th>
                <th className={claseEncabezado}>Cliente</th>
                <th className={claseEncabezado}>Periodo</th>
                <th className={claseEncabezado}>Equipos</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Origen</th>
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
                <TablaMensaje colSpan={7}>Cargando solicitudes...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron solicitudes.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={`${claseCelda} whitespace-nowrap font-medium`}>
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>{solicitanteEtiqueta(fila)}</td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoPeriodo(fila.inicio_solicitado, fila.fin_solicitado)}
                    </td>
                    <td className={claseCelda}>{resumirDetalles(fila.detalles)}</td>
                    <td className={claseCelda}>
                      <SolicitudEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
                    </td>
                    <td className={claseCelda}>{fila.etiqueta_origen}</td>
                    <td className={claseCelda}>
                      <Link
                        to={`/solicitudes-alquiler/${fila.id}`}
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
