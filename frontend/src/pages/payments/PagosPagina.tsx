import { useMemo, useState } from "react";
import { Link } from "react-router";
import { PagoEstadoInsignia } from "../../components/MantenimientoInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listarPagos } from "../../services/pagoServicio";
import type {
  ParametrosListaPagos,
  MetodoPago,
  EstadoPago,
} from "../../types/pagos";
import { formatoFecha } from "../../utils/fechas";
import {
  OPCIONES_METODO_PAGO,
  OPCIONES_ESTADO_PAGO,
} from "../../utils/pagoEstado";
import {
  tarjetaClase,
  campoClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

export function PagosPagina() {
  const [busqueda, establecerBusqueda] = useState("");
  const [metodo, establecerMetodo] = useState<MetodoPago | "">("");
  const [estado, establecerEstado] = useState<EstadoPago | "">("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerHasta] = useState("");
  const [pagina, establecerPagina] = useState(1);

  const busquedaDiferida = useValorDiferido(busqueda);

  const parametros = useMemo<ParametrosListaPagos>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: busquedaDiferida.trim(),
      metodo,
      estado,
      desde,
      hasta,
    }),
    [pagina, busquedaDiferida, metodo, estado, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listarPagos, parametros);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Pagos"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Pagos" },
        ]}
      />

      <div className="mb-3 grid gap-2 sm:grid-cols-5">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Código, referencia, alquiler o cliente"
          aria-label="Buscar pagos"
          className={campoClase(false)}
        />
        <select
          value={metodo}
          onChange={(evento) => {
            establecerMetodo(evento.target.value as MetodoPago | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por medio de pago"
          className={campoClase(false)}
        >
          <option value="">Todos los medios</option>
          {OPCIONES_METODO_PAGO.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as EstadoPago | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO_PAGO.map((opcion) => (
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
                <th className={claseEncabezado}>Alquiler</th>
                <th className={claseEncabezado}>Cliente</th>
                <th className={claseEncabezado}>Fecha</th>
                <th className={claseEncabezado}>Medio</th>
                <th className={claseEncabezado}>Referencia</th>
                <th className={claseEncabezado}>Importe</th>
                <th className={claseEncabezado}>Estado</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={8} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={8}>Cargando pagos...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={8}>
                  No se encontraron pagos.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr
                    key={fila.id}
                    className={
                      fila.estado === "anulado" ? "text-slate-500" : undefined
                    }
                  >
                    <td
                      className={`${claseCelda} whitespace-nowrap font-medium`}
                    >
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>
                      <Link
                        to={`/alquileres/${fila.alquiler_id}`}
                        className={enlacePequenoClase}
                      >
                        {fila.alquiler?.codigo ?? `#${fila.alquiler_id}`}
                      </Link>
                    </td>
                    <td className={claseCelda}>
                      {fila.alquiler?.cliente?.nombre ?? "—"}
                    </td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoFecha(fila.fecha_pago)}
                    </td>
                    <td className={claseCelda}>{fila.etiqueta_metodo}</td>
                    <td className={claseCelda}>{fila.referencia ?? "—"}</td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {fila.monto}
                    </td>
                    <td className={claseCelda}>
                      <PagoEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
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
