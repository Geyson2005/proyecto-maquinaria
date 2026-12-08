import { useState } from "react";
import { Link, useLocation, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { VincularClienteModal } from "../../components/VincularClienteModal";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { CotizacionPanel } from "../../components/CotizacionPanel";
import { MotivoModal } from "../../components/MotivoModal";
import {
  SolicitudEstadoInsignia,
  ReservaEstadoInsignia,
} from "../../components/AlquilerEstadoInsignias";
import { Pestanas } from "../../components/Pestanas";
import { IndisponibleLista } from "../../components/IndisponibleLista";
import { useConsultar } from "../../hooks/useConsultar";
import {
  aprobarAlquilerSolicitud,
  cancelarAlquilerSolicitud,
  obtenerAlquilerSolicitud,
  rechazarAlquilerSolicitud,
} from "../../services/alquilerSolicitudServicio";
import type { IndisponibleDetalle } from "../../types/alquileres";
import { obtenerIndisponible } from "../../utils/apiErrores";
import { formatoPeriodo } from "../../utils/fechas";
import { obtenerErrorMensaje } from "../../utils/errores";
import { formatoFechaHora } from "../../utils/formato";
import { puedeVincularCliente } from "../../utils/vincularCliente";
import {
  puedeCancelarSolicitud,
  puedeDecidirSolicitud,
  puedeEditarSolicitud,
  puedeReservar,
  solicitanteEtiqueta,
} from "../../utils/alquilerEstado";
import {
  tarjetaClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const PESTANAS = [
  { id: "detalle", etiqueta: "Detalle" },
  { id: "cotizacion", etiqueta: "Cotización" },
];

function Campo({
  etiqueta,
  valor,
}: {
  etiqueta: string;
  valor: string | null | undefined;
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

function DetalleSolicitud({ id }: { id: number }) {
  const ubicacion = useLocation();
  const { datos, cargando, error, recargar } = useConsultar(obtenerAlquilerSolicitud, id);
  const [pestana, establecerPestana] = useState("detalle");
  const [modal, establecerModal] = useState<"rechazar" | "cancelar" | "vincular" | null>(null);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );
  const [errorAccion, establecerErrorAccion] = useState<string | null>(null);
  const [indisponibles, establecerIndisponibles] = useState<IndisponibleDetalle[]>([]);
  const [aprobando, establecerAprobando] = useState(false);

  async function manejarAprobacion() {
    establecerErrorAccion(null);
    establecerIndisponibles([]);
    establecerAprobando(true);
    try {
      await aprobarAlquilerSolicitud(id);
      establecerAviso("Solicitud aprobada correctamente.");
      recargar();
    } catch (err) {
      establecerErrorAccion(obtenerErrorMensaje(err));
      establecerIndisponibles(obtenerIndisponible(err));
    } finally {
      establecerAprobando(false);
    }
  }

  async function manejarRechazo(motivo: string) {
    await rechazarAlquilerSolicitud(id, motivo);
    establecerModal(null);
    establecerAviso("Solicitud rechazada.");
    recargar();
  }

  async function manejarCancelacion(motivo: string) {
    await cancelarAlquilerSolicitud(id, motivo === "" ? undefined : motivo);
    establecerModal(null);
    establecerAviso("Solicitud cancelada.");
    recargar();
  }

  function clienteVinculado(creado: boolean) {
    establecerModal(null);
    establecerAviso(
      creado
        ? "Cliente creado y vinculado a la solicitud."
        : "Cliente vinculado a la solicitud.",
    );
    recargar();
  }

  const solicitud = datos;

  return (
    <div>
      <PaginaEncabezado
        titulo={solicitud ? `Solicitud ${solicitud.codigo}` : "Solicitud"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Solicitudes", to: "/solicitudes-alquiler" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          solicitud && (
            <>
              {puedeDecidirSolicitud(solicitud.estado) && (
                <>
                  <Boton onClick={manejarAprobacion} cargando={aprobando}>
                    Aprobar
                  </Boton>
                  <Boton
                    variante="secundario"
                    onClick={() => establecerModal("rechazar")}
                  >
                    Rechazar
                  </Boton>
                </>
              )}
              {puedeVincularCliente(solicitud) && (
                <Boton variante="secundario" onClick={() => establecerModal("vincular")}>
                  Vincular cliente
                </Boton>
              )}
              {puedeReservar(solicitud) && (
                <Link
                  to={`/reservas/nuevo?solicitud=${solicitud.id}`}
                  className={enlaceBotonClase}
                >
                  Crear reserva
                </Link>
              )}
              {puedeEditarSolicitud(solicitud.estado) && (
                <Link
                  to={`/solicitudes-alquiler/${solicitud.id}/editar`}
                  className={enlaceBotonClase}
                >
                  Editar
                </Link>
              )}
              {puedeCancelarSolicitud(solicitud.estado) && (
                <Boton variante="secundario" onClick={() => establecerModal("cancelar")}>
                  Cancelar solicitud
                </Boton>
              )}
            </>
          )
        }
      />

      {cargando && !solicitud && (
        <p className="text-sm text-slate-500">Cargando solicitud...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {errorAccion && (
        <div className="mb-3 space-y-2">
          <Alerta variante="error">{errorAccion}</Alerta>
          <IndisponibleLista detalles={indisponibles} />
        </div>
      )}

      {solicitud && (
        <>
          <div className="mb-3 flex items-center gap-2">
            <SolicitudEstadoInsignia
              estado={solicitud.estado}
              etiqueta={solicitud.etiqueta_estado}
            />
            <span className="text-xs text-slate-500">
              Origen: {solicitud.etiqueta_origen}
            </span>
          </div>

          <Pestanas detalles={PESTANAS} activo={pestana} alCambiar={establecerPestana} />

          <div role="tabpanel" className={`${tarjetaClase} mt-3 space-y-4 p-4`}>
            {pestana === "detalle" && (
              <>
                <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  <Campo etiqueta="Cliente" valor={solicitanteEtiqueta(solicitud)} />
                  <Campo
                    etiqueta="Periodo"
                    valor={formatoPeriodo(
                      solicitud.inicio_solicitado,
                      solicitud.fin_solicitado,
                    )}
                  />
                  <Campo etiqueta="Registrada por" valor={solicitud.creador?.nombre} />
                  <Campo
                    etiqueta="Registrada el"
                    valor={formatoFechaHora(solicitud.created_at)}
                  />
                  <Campo etiqueta="Observaciones" valor={solicitud.notas} />
                  {solicitud.decidido_en && (
                    <Campo
                      etiqueta="Decidida por"
                      valor={`${solicitud.responsable_decision?.nombre ?? "—"} el ${formatoFechaHora(solicitud.decidido_en)}`}
                    />
                  )}
                  {solicitud.motivo_decision && (
                    <Campo
                      etiqueta={
                        solicitud.estado === "rechazada"
                          ? "Motivo del rechazo"
                          : "Motivo de la cancelación"
                      }
                      valor={solicitud.motivo_decision}
                    />
                  )}
                </dl>

                {solicitud.prospecto && (
                  <section
                    aria-label="Datos del solicitante"
                    className="rounded border border-slate-200 p-3"
                  >
                    <h3 className="mb-2 text-sm font-semibold text-slate-900">
                      Datos del solicitante (sin cliente registrado)
                    </h3>
                    <dl className="grid gap-3 sm:grid-cols-3">
                      <Campo
                        etiqueta="Documento"
                        valor={solicitud.prospecto.documento}
                      />
                      <Campo etiqueta="Teléfono" valor={solicitud.prospecto.telefono} />
                      <Campo
                        etiqueta="Correo electrónico"
                        valor={solicitud.prospecto.email}
                      />
                    </dl>
                    {puedeVincularCliente(solicitud) && (
                      <p className="mt-2 text-xs text-slate-600">
                        Vincule un cliente registrado o cree uno con estos datos
                        para poder reservar los equipos.
                      </p>
                    )}
                  </section>
                )}

                <div>
                  <h3 className="mb-1 text-sm font-semibold text-slate-900">
                    Equipos solicitados
                  </h3>
                  <div className="overflow-x-auto">
                    <table className="min-w-full divide-y divide-slate-200 text-sm">
                      <thead className="bg-slate-50">
                        <tr>
                          <th className={claseEncabezado}>Equipo o categoría</th>
                          <th className={claseEncabezado}>Cantidad</th>
                        </tr>
                      </thead>
                      <tbody className="divide-y divide-slate-100">
                        {(solicitud.detalles ?? []).map((detalle) => (
                          <tr key={detalle.id}>
                            <td className={claseCelda}>
                              {detalle.equipos
                                ? `${detalle.equipos.codigo} · ${detalle.equipos.nombre}`
                                : `Categoría ${detalle.categoria?.nombre ?? ""}`}
                            </td>
                            <td className={claseCelda}>{detalle.cantidad}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                </div>

                <div>
                  <h3 className="mb-1 text-sm font-semibold text-slate-900">
                    Reservas
                  </h3>
                  {(solicitud.reservas ?? []).length === 0 ? (
                    <p className="text-sm text-slate-600">
                      La solicitud no tiene reservas.
                    </p>
                  ) : (
                    <ul className="space-y-1 text-sm">
                      {(solicitud.reservas ?? []).map((reserva) => (
                        <li
                          key={reserva.id}
                          className="flex items-center gap-2"
                        >
                          <Link
                            to={`/reservas/${reserva.id}`}
                            className={enlacePequenoClase}
                          >
                            {reserva.codigo}
                          </Link>
                          <ReservaEstadoInsignia
                            estado={reserva.estado}
                            etiqueta={reserva.etiqueta_estado}
                          />
                        </li>
                      ))}
                    </ul>
                  )}
                </div>
              </>
            )}
            {pestana === "cotizacion" && <CotizacionPanel solicitudId={solicitud.id} />}
          </div>
        </>
      )}

      {modal === "rechazar" && (
        <MotivoModal
          titulo="Rechazar solicitud"
          etiqueta="Motivo del rechazo"
          confirmacionEtiqueta="Confirmar rechazo"
          required
          requeridoMensaje="Debe indicar el motivo del rechazo."
          alConfirmacion={manejarRechazo}
          alCerrar={() => establecerModal(null)}
        />
      )}

      {modal === "cancelar" && (
        <MotivoModal
          titulo="Cancelar solicitud"
          etiqueta="Motivo de la cancelación"
          confirmacionEtiqueta="Confirmar cancelación"
          required={false}
          ayuda="Opcional."
          alConfirmacion={manejarCancelacion}
          alCerrar={() => establecerModal(null)}
        />
      )}

      {modal === "vincular" && solicitud && (
        <VincularClienteModal
          solicitud={solicitud}
          alCerrar={() => establecerModal(null)}
          alVincular={clienteVinculado}
        />
      )}
    </div>
  );
}

export function AlquilerSolicitudDetallePagina() {
  const { id } = useParams();
  const solicitudId = Number(id);

  return Number.isInteger(solicitudId) ? (
    <DetalleSolicitud id={solicitudId} />
  ) : (
    <NoEncontradoPagina />
  );
}
