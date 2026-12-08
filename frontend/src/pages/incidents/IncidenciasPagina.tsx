import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { IncidenciaEstadoInsignia } from "../../components/OperacionInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaIncidencias } from "../../services/incidenciaServicio";
import type {
  IncidenciaListaParametros,
  IncidenciaGravedad,
  IncidenciaEstado,
  IncidenciaTipo,
} from "../../types/alquilerOperaciones";
import { formatoFechaHora } from "../../utils/formato";
import {
  OPCIONES_ESTADO_INCIDENCIA,
  OPCIONES_TIPO_INCIDENCIA,
  OPCIONES_GRAVEDAD,
} from "../../utils/operacionEstado";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function IncidenciasPagina() {
  const ubicacion = useLocation();
  const [busqueda, establecerBusqueda] = useState("");
  const [estado, establecerEstado] = useState<IncidenciaEstado | "">("");
  const [tipo, establecerTipo] = useState<IncidenciaTipo | "">("");
  const [gravedad, establecerGravedad] = useState<IncidenciaGravedad | "">("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<IncidenciaListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      estado,
      tipo,
      gravedad,
    }),
    [pagina, diferidoBusqueda, estado, tipo, gravedad],
  );

  const { datos, cargando, error } = useLista(listaIncidencias, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Incidencias"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Incidencias" }]}
        acciones={
          <Link to="/incidencias/nuevo" className={enlaceBotonClase}>
            Registrar incidencia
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

      <div className="mb-3 grid gap-2 sm:grid-cols-4">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Código, equipo o descripción"
          aria-label="Buscar incidencias"
          className={campoClase(false)}
        />
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as IncidenciaEstado | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO_INCIDENCIA.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={tipo}
          onChange={(evento) => {
            establecerTipo(evento.target.value as IncidenciaTipo | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por tipo"
          className={campoClase(false)}
        >
          <option value="">Todos los tipos</option>
          {OPCIONES_TIPO_INCIDENCIA.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={gravedad}
          onChange={(evento) => {
            establecerGravedad(evento.target.value as IncidenciaGravedad | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por severidad"
          className={campoClase(false)}
        >
          <option value="">Todas las severidades</option>
          {OPCIONES_GRAVEDAD.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Código</th>
                <th className={claseEncabezado}>Equipo</th>
                <th className={claseEncabezado}>Tipo</th>
                <th className={claseEncabezado}>Severidad</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Registrada</th>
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
                <TablaMensaje colSpan={7}>Cargando incidencias...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron incidencias.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={`${claseCelda} whitespace-nowrap font-medium`}>
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>
                      {fila.equipos
                        ? `${fila.equipos.codigo} · ${fila.equipos.nombre}`
                        : "—"}
                    </td>
                    <td className={claseCelda}>{fila.etiqueta_tipo}</td>
                    <td className={claseCelda}>{fila.etiqueta_gravedad}</td>
                    <td className={claseCelda}>
                      <IncidenciaEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
                    </td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoFechaHora(fila.created_at)}
                    </td>
                    <td className={claseCelda}>
                      <Link
                        to={`/incidencias/${fila.id}`}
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
