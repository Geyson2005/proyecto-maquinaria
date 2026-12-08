import { useMemo, useState } from "react";
import { Link, useLocation, useSearchParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { MantenimientoEstadoInsignia } from "../../components/MantenimientoInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listarMantenimientos } from "../../services/mantenimientoServicio";
import type {
  ParametrosListaMantenimientos,
  EstadoMantenimiento,
  TipoMantenimiento,
} from "../../types/mantenimiento";
import { ROLES_GESTION_MANTENIMIENTO } from "../../utils/mantenimientoRoles";
import {
  OPCIONES_ESTADO_MANTENIMIENTO,
  OPCIONES_TIPO_MANTENIMIENTO,
  esEstadoMantenimiento,
  periodoMantenimiento,
} from "../../utils/mantenimientoEstado";
import { tieneRol } from "../../utils/permisos";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function MantenimientosPagina() {
  const ubicacion = useLocation();
  const { usuario } = useAutenticacion();
  const [parametrosBusqueda] = useSearchParams();
  const estadoInicial = parametrosBusqueda.get("estado");
  const [busqueda, establecerBusqueda] = useState("");
  const [estado, establecerEstado] = useState<EstadoMantenimiento | "">(
    esEstadoMantenimiento(estadoInicial) ? estadoInicial : "",
  );
  const [tipo, establecerTipo] = useState<TipoMantenimiento | "">("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerHasta] = useState("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const busquedaDiferida = useValorDiferido(busqueda);

  const parametros = useMemo<ParametrosListaMantenimientos>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: busquedaDiferida.trim(),
      estado,
      tipo,
      desde,
      hasta,
    }),
    [pagina, busquedaDiferida, estado, tipo, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listarMantenimientos, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Mantenimientos"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Mantenimientos" }]}
        acciones={
          tieneRol(usuario, ...ROLES_GESTION_MANTENIMIENTO) && (
            <Link to="/mantenimientos/nuevo" className={enlaceBotonClase}>
              Registrar mantenimiento
            </Link>
          )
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
          placeholder="Código, equipo o descripción"
          aria-label="Buscar mantenimientos"
          className={campoClase(false)}
        />
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as EstadoMantenimiento | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO_MANTENIMIENTO.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={tipo}
          onChange={(evento) => {
            establecerTipo(evento.target.value as TipoMantenimiento | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por tipo"
          className={campoClase(false)}
        >
          <option value="">Todos los tipos</option>
          {OPCIONES_TIPO_MANTENIMIENTO.map((opcion) => (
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
            establecerHasta(evento.target.value);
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
                <th className={claseEncabezado}>Equipo</th>
                <th className={claseEncabezado}>Tipo</th>
                <th className={claseEncabezado}>Periodo</th>
                <th className={claseEncabezado}>Responsable</th>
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
                <TablaMensaje colSpan={7}>
                  Cargando mantenimientos...
                </TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron mantenimientos.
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
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {periodoMantenimiento(fila)}
                    </td>
                    <td className={claseCelda}>{fila.tecnico?.nombre ?? "—"}</td>
                    <td className={claseCelda}>
                      <MantenimientoEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
                    </td>
                    <td className={claseCelda}>
                      <Link
                        to={`/mantenimientos/${fila.id}`}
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
