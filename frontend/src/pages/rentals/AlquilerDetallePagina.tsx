import { useState } from "react";
import { Link, useLocation, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { EntregaModal } from "../../components/EntregaModal";
import {
  IncidenciaEstadoInsignia,
  DetalleEstadoInsignia,
  SeguimientoInsignia,
} from "../../components/OperacionInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { MotivoModal } from "../../components/MotivoModal";
import { SeccionPagosAlquiler } from "../../components/SeccionPagosAlquiler";
import { DevolucionModal } from "../../components/DevolucionModal";
import { useConsultar } from "../../hooks/useConsultar";
import { cancelarAlquiler, obtenerAlquiler } from "../../services/alquilerServicio";
import type { AlquilerConPagos } from "../../types/pagos";
import { formatoFecha, formatoPeriodo } from "../../utils/fechas";
import { formatoFechaHora } from "../../utils/formato";
import {
  puedeCancelarAlquiler,
  puedeEntregar,
  puedeDevolucion,
  solicitanteNombre,
} from "../../utils/operacionEstado";
import {
  tarjetaClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

function Campo({
  etiqueta,
  value: valor,
}: {
  etiqueta: string;
  value: string | null | undefined;
}) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{etiqueta}</dt>
      <dd className="text-sm text-slate-900">
        {valor && valor !== "" ? valor : "—"}
      </dd>
    </div>
  );
}

function DetalleAlquiler({ id }: { id: number }) {
  const ubicacion = useLocation();
  const { datos, cargando, error, recargar } = useConsultar(obtenerAlquiler, id);
  const [modal, establecerModal] = useState<"delivery" | "return" | "cancelar" | null>(
    null,
  );
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  function terminado(mensaje: string) {
    establecerModal(null);
    establecerAviso(mensaje);
    recargar();
  }

  async function manejarCancelacion(motivo: string) {
    await cancelarAlquiler(id, motivo);
    terminado("Alquiler cancelado. Los equipos quedaron disponibles de nuevo.");
  }

  // La API envía además la cobranza del alquiler (total pagado, saldo y pagos).
  const alquiler = datos as AlquilerConPagos | null;

  return (
    <div>
      <PaginaEncabezado
        titulo={alquiler ? `Alquiler ${alquiler.codigo}` : "Alquiler"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Alquileres", to: "/alquileres" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          alquiler && (
            <>
              {puedeEntregar(alquiler) && (
                <Boton onClick={() => establecerModal("delivery")}>
                  Registrar entrega
                </Boton>
              )}
              {puedeDevolucion(alquiler) && (
                <Boton onClick={() => establecerModal("return")}>
                  Registrar devolución
                </Boton>
              )}
              {puedeCancelarAlquiler(alquiler) && (
                <Boton variante="secundario" onClick={() => establecerModal("cancelar")}>
                  Cancelar alquiler
                </Boton>
              )}
            </>
          )
        }
      />

      {cargando && !alquiler && (
        <p className="text-sm text-slate-500">Cargando alquiler...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {alquiler && (
        <div className="space-y-4">
          <section className={`${tarjetaClase} space-y-3 p-4`}>
            <div className="flex items-center gap-2">
              <SeguimientoInsignia
                estado={alquiler.estado_seguimiento}
                etiqueta={alquiler.etiqueta_seguimiento}
                diasAtraso={alquiler.dias_atraso}
              />
              <span className="text-xs text-slate-500">
                Estado: {alquiler.etiqueta_estado}
              </span>
            </div>

            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
              <Campo etiqueta="Cliente" value={solicitanteNombre(alquiler)} />
              <Campo
                etiqueta="Periodo"
                value={formatoPeriodo(
                  alquiler.fecha_inicio,
                  alquiler.fecha_devolucion_prevista,
                )}
              />
              <Campo
                etiqueta={
                  alquiler.origen_monto === "manual"
                    ? "Monto total (manual)"
                    : "Monto total (calculado)"
                }
                value={alquiler.monto_total}
              />
              <Campo
                etiqueta="Reserva de origen"
                value={alquiler.reserva?.codigo ?? "Alquiler directo"}
              />
              <Campo
                etiqueta="Registrado el"
                value={formatoFechaHora(alquiler.created_at)}
              />
              {alquiler.completado_en && (
                <Campo
                  etiqueta="Finalizado el"
                  value={formatoFechaHora(alquiler.completado_en)}
                />
              )}
              {alquiler.cancelado_en && (
                <>
                  <Campo
                    etiqueta="Cancelado el"
                    value={formatoFechaHora(alquiler.cancelado_en)}
                  />
                  <Campo
                    etiqueta="Motivo de la cancelación"
                    value={alquiler.motivo_cancelacion}
                  />
                </>
              )}
            </dl>

            {alquiler.reserva && (
              <Link
                to={`/reservas/${alquiler.reserva.id}`}
                className={enlacePequenoClase}
              >
                Ver la reserva {alquiler.reserva.codigo}
              </Link>
            )}
          </section>

          {alquiler.saldo !== undefined && (
            <SeccionPagosAlquiler alquiler={alquiler} alCambiar={terminado} />
          )}

          <section className={tarjetaClase}>
            <h2 className="border-b border-slate-200 px-4 py-3 text-sm font-semibold text-slate-900">
              Equipos
            </h2>
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-slate-200 text-sm">
                <thead className="bg-slate-50">
                  <tr>
                    <th className={claseEncabezado}>Equipo</th>
                    <th className={claseEncabezado}>Estado</th>
                    <th className={claseEncabezado}>Entregado el</th>
                    <th className={claseEncabezado}>Devuelto el</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {(alquiler.detalles ?? []).map((detalle) => (
                    <tr key={detalle.id}>
                      <td
                        className={claseCelda}
                      >{`${detalle.equipos?.codigo ?? ""} · ${detalle.equipos?.nombre ?? ""}`}</td>
                      <td className={claseCelda}>
                        <DetalleEstadoInsignia
                          estado={detalle.estado}
                          etiqueta={detalle.etiqueta_estado}
                        />
                      </td>
                      <td className={claseCelda}>
                        {formatoFecha(detalle.fecha_entrega)}
                      </td>
                      <td className={claseCelda}>
                        {formatoFecha(detalle.fecha_devolucion)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </section>

          <section className={`${tarjetaClase} p-4`}>
            <h2 className="mb-2 text-sm font-semibold text-slate-900">
              Entregas
            </h2>
            {(alquiler.entregas ?? []).length === 0 ? (
              <p className="text-sm text-slate-600">
                Aún no se registraron entregas.
              </p>
            ) : (
              <ul className="space-y-3">
                {(alquiler.entregas ?? []).map((entrega) => (
                  <li
                    key={entrega.id}
                    className="rounded border border-slate-200 p-3 text-sm"
                  >
                    <p className="font-medium text-slate-900">
                      {`Entrega del ${formatoFecha(entrega.fecha_entrega)}`}
                      {entrega.responsable_entrega
                        ? ` · ${entrega.responsable_entrega.nombre}`
                        : ""}
                    </p>
                    {entrega.nombre_receptor && (
                      <p className="text-slate-600">{`Recibió: ${entrega.nombre_receptor}`}</p>
                    )}
                    <ul className="mt-1 lista-disc pl-5 text-slate-700">
                      {entrega.detalles.map((linea, index) => (
                        <li key={index}>
                          {`${linea.equipos?.codigo ?? ""}: ${linea.etiqueta_condicion}`}
                          {linea.accesorios
                            ? ` · Accesorios: ${linea.accesorios}`
                            : ""}
                          {linea.observaciones ? ` · ${linea.observaciones}` : ""}
                        </li>
                      ))}
                    </ul>
                  </li>
                ))}
              </ul>
            )}
          </section>

          <section className={`${tarjetaClase} p-4`}>
            <h2 className="mb-2 text-sm font-semibold text-slate-900">
              Devoluciones
            </h2>
            {(alquiler.devoluciones ?? []).length === 0 ? (
              <p className="text-sm text-slate-600">
                Aún no se registraron devoluciones.
              </p>
            ) : (
              <ul className="space-y-3">
                {(alquiler.devoluciones ?? []).map((registro) => (
                  <li
                    key={registro.id}
                    className="rounded border border-slate-200 p-3 text-sm"
                  >
                    <p className="font-medium text-slate-900">
                      {`Devolución del ${formatoFecha(registro.fecha_devolucion)}`}
                      {registro.responsable_registro ? ` · ${registro.responsable_registro.nombre}` : ""}
                    </p>
                    <ul className="mt-1 lista-disc pl-5 text-slate-700">
                      {registro.detalles.map((linea, index) => (
                        <li key={index}>
                          {`${linea.equipos?.codigo ?? ""}: ${linea.etiqueta_resultado}`}
                          {linea.descripcion_dano
                            ? ` · Daño: ${linea.descripcion_dano}`
                            : ""}
                          {linea.elementos_faltantes
                            ? ` · Faltantes: ${linea.elementos_faltantes}`
                            : ""}
                        </li>
                      ))}
                    </ul>
                  </li>
                ))}
              </ul>
            )}
          </section>

          <section className={`${tarjetaClase} p-4`}>
            <h2 className="mb-2 text-sm font-semibold text-slate-900">
              Incidencias
            </h2>
            {(alquiler.incidencias ?? []).length === 0 ? (
              <p className="text-sm text-slate-600">
                El alquiler no tiene incidencias.
              </p>
            ) : (
              <ul className="space-y-1 text-sm">
                {(alquiler.incidencias ?? []).map((incidencia) => (
                  <li key={incidencia.id} className="flex items-center gap-2">
                    <Link
                      to={`/incidencias/${incidencia.id}`}
                      className={enlacePequenoClase}
                    >
                      {incidencia.codigo}
                    </Link>
                    <IncidenciaEstadoInsignia
                      estado={incidencia.estado}
                      etiqueta={incidencia.etiqueta_estado}
                    />
                  </li>
                ))}
              </ul>
            )}
          </section>
        </div>
      )}

      {modal === "delivery" && alquiler && (
        <EntregaModal
          alquiler={alquiler}
          alCerrar={() => establecerModal(null)}
          alRegistrar={() => terminado("Entrega registrada correctamente.")}
        />
      )}

      {modal === "return" && alquiler && (
        <DevolucionModal
          alquiler={alquiler}
          alCerrar={() => establecerModal(null)}
          alRegistrar={() => terminado("Devolución registrada correctamente.")}
        />
      )}

      {modal === "cancelar" && (
        <MotivoModal
          titulo="Cancelar alquiler"
          etiqueta="Motivo de la cancelación"
          confirmacionEtiqueta="Confirmar cancelación"
          required
          requeridoMensaje="Debe indicar el motivo de la cancelación."
          ayuda="Al cancelar, los equipos vuelven a estar disponibles en el periodo."
          alConfirmacion={manejarCancelacion}
          alCerrar={() => establecerModal(null)}
        />
      )}
    </div>
  );
}

export function AlquilerDetallePagina() {
  const { id } = useParams();
  const alquilerId = Number(id);

  return Number.isInteger(alquilerId) ? (
    <DetalleAlquiler id={alquilerId} />
  ) : (
    <NoEncontradoPagina />
  );
}
