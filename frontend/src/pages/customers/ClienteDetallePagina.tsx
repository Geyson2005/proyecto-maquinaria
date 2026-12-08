import { useMemo, useState } from "react";
import { Link, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { EstadoInsignia } from "../../components/EstadoInsignia";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useLista } from "../../hooks/useLista";
import { useRecurso } from "../../hooks/useRecurso";
import {
  obtenerCliente,
  listaClienteAlquileres,
} from "../../services/clienteServicio";
import type { AlquilerListaParametros } from "../../types/clientes";
import { formatoFecha } from "../../utils/fechas";
import { formatoFechaHora } from "../../utils/formato";
import {
  tarjetaClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const POR_PAGINA = 10;

function Campo({ etiqueta, valor }: { etiqueta: string; valor: string | null }) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{etiqueta}</dt>
      <dd className="text-sm text-slate-900">
        {valor && valor !== "" ? valor : "—"}
      </dd>
    </div>
  );
}

function AlquilerHistorial({ clienteId }: { clienteId: number }) {
  const [pagina, establecerPagina] = useState(1);
  const parametros = useMemo<AlquilerListaParametros>(
    () => ({ clienteId, page: pagina, per_page: POR_PAGINA }),
    [clienteId, pagina],
  );
  const { datos, cargando, error } = useLista(listaClienteAlquileres, parametros);
  const filas = datos?.data ?? [];

  return (
    <section className={`${tarjetaClase} mt-4`}>
      <h2 className="border-b border-slate-200 px-4 py-3 text-sm font-semibold text-slate-900">
        Historial de alquileres
      </h2>
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={claseEncabezado}>Código</th>
              <th className={claseEncabezado}>Inicio</th>
              <th className={claseEncabezado}>Devolución prevista</th>
              <th className={claseEncabezado}>Equipos</th>
              <th className={claseEncabezado}>Estado</th>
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
                El cliente no tiene alquileres registrados.
              </TablaMensaje>
            )}
            {!error &&
              filas.map((alquiler) => (
                <tr key={alquiler.id}>
                  <td className={claseCelda}>
                    <Link
                      to={`/alquileres/${alquiler.id}`}
                      className={enlacePequenoClase}
                    >
                      {alquiler.codigo}
                    </Link>
                  </td>
                  <td className={claseCelda}>{formatoFecha(alquiler.fecha_inicio)}</td>
                  <td className={claseCelda}>
                    {formatoFecha(alquiler.fecha_devolucion_prevista)}
                  </td>
                  <td className={claseCelda}>
                    {(alquiler.detalles ?? [])
                      .map((detalle) => detalle.equipos?.codigo)
                      .filter(Boolean)
                      .join(", ") || "—"}
                  </td>
                  <td className={claseCelda}>
                    {alquiler.etiqueta_seguimiento ??
                      alquiler.etiqueta_estado ??
                      alquiler.estado}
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
    </section>
  );
}

export function ClienteDetallePagina() {
  const { id } = useParams();
  const clienteId = Number(id);
  const {
    datos: cliente,
    cargando,
    error,
  } = useRecurso(obtenerCliente, clienteId);

  if (!Number.isInteger(clienteId)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo={cliente ? cliente.nombre : "Cliente"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Clientes", to: "/clientes" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          cliente && (
            <Link
              to={`/clientes/${cliente.id}/editar`}
              className={enlaceBotonClase}
            >
              Editar
            </Link>
          )
        }
      />

      {cargando && <p className="text-sm text-slate-500">Cargando cliente...</p>}
      {error && <Alerta variante="error">{error}</Alerta>}

      {cliente && (
        <>
          <section className={`${tarjetaClase} p-4`}>
            <div className="mb-3 flex items-center gap-2">
              <EstadoInsignia variante={cliente.esta_activo ? "exito" : "error"}>
                {cliente.esta_activo ? "Activo" : "Inactivo"}
              </EstadoInsignia>
              <span className="text-xs text-slate-500">
                Registrado el {formatoFechaHora(cliente.created_at)}
              </span>
            </div>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
              <Campo
                etiqueta={cliente.etiqueta_tipo_documento}
                valor={cliente.numero_documento}
              />
              <Campo
                etiqueta="Persona de contacto"
                valor={cliente.nombre_contacto}
              />
              <Campo etiqueta="Teléfono" valor={cliente.telefono} />
              <Campo etiqueta="Correo electrónico" valor={cliente.email} />
              <Campo etiqueta="Dirección" valor={cliente.direccion} />
              <Campo etiqueta="Notas" valor={cliente.notas} />
            </dl>
          </section>

          <AlquilerHistorial clienteId={cliente.id} />
        </>
      )}
    </div>
  );
}
