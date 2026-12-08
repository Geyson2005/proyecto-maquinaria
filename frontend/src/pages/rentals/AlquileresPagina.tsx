import { useMemo, useState } from "react";
import { Link, useLocation, useSearchParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { SeguimientoInsignia } from "../../components/OperacionInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaAlquileres } from "../../services/alquilerServicio";
import type {
  AlquilerListaParametros,
  SeguimientoEstado,
} from "../../types/alquilerOperaciones";
import { formatoPeriodo } from "../../utils/fechas";
import {
  ETIQUETAS_SEGUIMIENTO,
  OPCIONES_SEGUIMIENTO,
  solicitanteNombre,
  resumirEquipo,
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

function seguimientoInicial(valor: string | null): SeguimientoEstado | "" {
  return valor !== null && Object.keys(ETIQUETAS_SEGUIMIENTO).includes(valor)
    ? (valor as SeguimientoEstado)
    : "";
}

export function AlquileresPagina() {
  const ubicacion = useLocation();
  const [parametrosBusqueda] = useSearchParams();
  const [busqueda, establecerBusqueda] = useState("");
  // Las tarjetas del panel llegan con ?estado_seguimiento=… para mostrar directamente el grupo elegido.
  const [seguimiento, establecerSeguimiento] = useState<SeguimientoEstado | "">(() =>
    seguimientoInicial(parametrosBusqueda.get("estado_seguimiento")),
  );
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerHasta] = useState("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const busquedaDiferida = useValorDiferido(busqueda);

  const parametros = useMemo<AlquilerListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: busquedaDiferida.trim(),
      estado_seguimiento: seguimiento,
      desde,
      hasta,
    }),
    [pagina, busquedaDiferida, seguimiento, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listaAlquileres, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Alquileres"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Alquileres" }]}
        acciones={
          <Link to="/alquileres/nuevo" className={enlaceBotonClase}>
            Nuevo alquiler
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
          placeholder="Código o cliente"
          aria-label="Buscar alquileres"
          className={campoClase(false)}
        />
        <select
          value={seguimiento}
          onChange={(evento) => {
            establecerSeguimiento(evento.target.value as SeguimientoEstado | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por seguimiento"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_SEGUIMIENTO.map((opcion) => (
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
                <th className={claseEncabezado}>Cliente</th>
                <th className={claseEncabezado}>Periodo</th>
                <th className={claseEncabezado}>Equipos</th>
                <th className={claseEncabezado}>Seguimiento</th>
                <th className={claseEncabezado}>Monto</th>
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
                <TablaMensaje colSpan={7}>Cargando alquileres...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron alquileres.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr
                    key={fila.id}
                    className={
                      fila.estado_seguimiento === "atrasado"
                        ? "bg-red-50"
                        : undefined
                    }
                  >
                    <td className={`${claseCelda} whitespace-nowrap font-medium`}>
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>{solicitanteNombre(fila)}</td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoPeriodo(fila.fecha_inicio, fila.fecha_devolucion_prevista)}
                    </td>
                    <td className={claseCelda}>{resumirEquipo(fila.detalles)}</td>
                    <td className={claseCelda}>
                      <SeguimientoInsignia
                        estado={fila.estado_seguimiento}
                        etiqueta={fila.etiqueta_seguimiento}
                        diasAtraso={fila.dias_atraso}
                      />
                    </td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {fila.monto_total}
                    </td>
                    <td className={claseCelda}>
                      <Link
                        to={`/alquileres/${fila.id}`}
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
