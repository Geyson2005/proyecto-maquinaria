import { useMemo, useState } from "react";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useLista } from "../../hooks/useLista";
import { listaEquipoHistorial } from "../../services/equipoServicio";
import type {
  TipoEventoHistorial,
  HistorialListaParametros,
} from "../../types/equipo";
import { formatoFechaHora } from "../../utils/formato";
import { campoClase, claseCelda, claseEncabezado } from "../../utils/estilos";

const POR_PAGINA = 10;

const ETIQUETAS_TIPO: Record<TipoEventoHistorial, string> = {
  cambio_estado: "Cambio de estado",
  reserva: "Reserva",
  alquiler: "Alquiler",
  devolucion: "Devolución",
  mantenimiento: "Mantenimiento",
};

const OPCIONES_TIPO = (Object.keys(ETIQUETAS_TIPO) as TipoEventoHistorial[]).map(
  (valor) => ({
    value: valor,
    etiqueta: ETIQUETAS_TIPO[valor],
  }),
);

export function EquipoHistorialPestana({ equipoId }: { equipoId: number }) {
  const [tipo, establecerTipo] = useState<TipoEventoHistorial | "">("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerA] = useState("");
  const [pagina, establecerPagina] = useState(1);

  const parametros = useMemo<HistorialListaParametros>(
    () => ({ equipoId, tipo, desde, hasta, page: pagina, per_page: POR_PAGINA }),
    [equipoId, tipo, desde, hasta, pagina],
  );

  const { datos, cargando, error } = useLista(listaEquipoHistorial, parametros);
  const filas = datos?.data ?? [];
  const tieneFiltros = tipo !== "" || desde !== "" || hasta !== "";

  return (
    <div>
      <div className="mb-3 grid gap-2 sm:grid-cols-3">
        <select
          value={tipo}
          onChange={(evento) => {
            establecerTipo(evento.target.value as TipoEventoHistorial | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por tipo de movimiento"
          className={campoClase(false)}
        >
          <option value="">Todos los movimientos</option>
          {OPCIONES_TIPO.map((opcion) => (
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
          aria-label="Fecha inicial"
          className={campoClase(false)}
        />
        <input
          type="date"
          value={hasta}
          onChange={(evento) => {
            establecerA(evento.target.value);
            establecerPagina(1);
          }}
          aria-label="Fecha final"
          className={campoClase(false)}
        />
      </div>

      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={claseEncabezado}>Fecha</th>
              <th className={claseEncabezado}>Tipo</th>
              <th className={claseEncabezado}>Movimiento</th>
              <th className={claseEncabezado}>Detalle</th>
              <th className={claseEncabezado}>Usuario</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {error && (
              <TablaMensaje colSpan={5} tono="error">
                {error}
              </TablaMensaje>
            )}
            {!error && cargando && filas.length === 0 && (
              <TablaMensaje colSpan={5}>Cargando historial...</TablaMensaje>
            )}
            {!error && !cargando && filas.length === 0 && (
              <TablaMensaje colSpan={5}>
                {tieneFiltros
                  ? "No se encontraron movimientos con los filtros aplicados."
                  : "El equipo no tiene movimientos registrados."}
              </TablaMensaje>
            )}
            {!error &&
              filas.map((evento) => (
                <tr key={evento.id}>
                  <td className={`${claseCelda} whitespace-nowrap`}>
                    {formatoFechaHora(evento.ocurrido_en)}
                  </td>
                  <td className={claseCelda}>{ETIQUETAS_TIPO[evento.tipo]}</td>
                  <td className={claseCelda}>{evento.titulo}</td>
                  <td className={claseCelda}>{evento.detalle ?? "—"}</td>
                  <td className={claseCelda}>{evento.actor?.nombre ?? "—"}</td>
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
  );
}
