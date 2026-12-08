import { useState } from "react";
import { Link, useLocation, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { MotivoModal } from "../../components/MotivoModal";
import { ReservaEstadoInsignia } from "../../components/AlquilerEstadoInsignias";
import { useConsultar } from "../../hooks/useConsultar";
import {
  cancelarReserva,
  obtenerReserva,
} from "../../services/reservaServicio";
import { formatoPeriodo } from "../../utils/fechas";
import { formatoFechaHora } from "../../utils/formato";
import { puedeCancelarReserva } from "../../utils/alquilerEstado";
import {
  tarjetaClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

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

function ReservaDetalle({ id }: { id: number }) {
  const ubicacion = useLocation();
  const { datos, cargando, error, recargar } = useConsultar(obtenerReserva, id);
  const [cancelando, establecerCancelando] = useState(false);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  async function manejarCancelar(motivo: string) {
    await cancelarReserva(id, motivo);
    establecerCancelando(false);
    establecerAviso("Reserva cancelada. Los equipos quedaron disponibles de nuevo.");
    recargar();
  }

  const reserva = datos;

  return (
    <div>
      <PaginaEncabezado
        titulo={reserva ? `Reserva ${reserva.codigo}` : "Reserva"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Reservas", to: "/reservas" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          reserva &&
          puedeCancelarReserva(reserva.estado) && (
            <>
              <Link
                to={`/alquileres/nuevo?reserva=${reserva.id}`}
                className={enlaceBotonClase}
              >
                Convertir en alquiler
              </Link>
              <Boton variante="secundario" onClick={() => establecerCancelando(true)}>
                Cancelar reserva
              </Boton>
            </>
          )
        }
      />

      {cargando && !reserva && (
        <p className="text-sm text-slate-500">Cargando reserva...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {reserva && (
        <div className={`${tarjetaClase} space-y-4 p-4`}>
          <div className="flex items-center gap-2">
            <ReservaEstadoInsignia
              estado={reserva.estado}
              etiqueta={reserva.etiqueta_estado}
            />
          </div>

          <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Campo etiqueta="Cliente" valor={reserva.cliente?.nombre} />
            <Campo
              etiqueta="Periodo"
              valor={formatoPeriodo(reserva.fecha_inicio, reserva.fecha_fin)}
            />
            <Campo
              etiqueta="Solicitud de origen"
              valor={reserva.solicitud_alquiler?.codigo ?? "Reserva directa"}
            />
            <Campo
              etiqueta="Vence el"
              valor={
                reserva.vence_en
                  ? formatoFechaHora(reserva.vence_en)
                  : null
              }
            />
            <Campo
              etiqueta="Creada el"
              valor={formatoFechaHora(reserva.created_at)}
            />
            {reserva.cancelado_en && (
              <>
                <Campo
                  etiqueta="Cancelada por"
                  valor={`${reserva.cancelador?.nombre ?? "—"} el ${formatoFechaHora(reserva.cancelado_en)}`}
                />
                <Campo
                  etiqueta="Motivo de la cancelación"
                  valor={reserva.motivo_cancelacion}
                />
              </>
            )}
          </dl>

          {reserva.solicitud_alquiler && (
            <Link
              to={`/solicitudes-alquiler/${reserva.solicitud_alquiler.id}`}
              className={enlacePequenoClase}
            >
              Ver la solicitud {reserva.solicitud_alquiler.codigo}
            </Link>
          )}

          <div>
            <h3 className="mb-1 text-sm font-semibold text-slate-900">
              Equipos reservados
            </h3>
            <div className="overflow-x-auto">
              <table className="min-w-full divide-y divide-slate-200 text-sm">
                <thead className="bg-slate-50">
                  <tr>
                    <th className={claseEncabezado}>Código</th>
                    <th className={claseEncabezado}>Equipo</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {(reserva.detalles ?? []).map((detalle) => (
                    <tr key={detalle.id}>
                      <td className={claseCelda}>{detalle.equipos?.codigo}</td>
                      <td className={claseCelda}>{detalle.equipos?.nombre}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      )}

      {cancelando && (
        <MotivoModal
          titulo="Cancelar reserva"
          etiqueta="Motivo de la cancelación"
          confirmacionEtiqueta="Confirmar cancelación"
          required
          requeridoMensaje="Debe indicar el motivo de la cancelación."
          ayuda="Al cancelar, los equipos vuelven a estar disponibles en el periodo."
          alConfirmacion={manejarCancelar}
          alCerrar={() => establecerCancelando(false)}
        />
      )}
    </div>
  );
}

export function ReservaDetallePagina() {
  const { id } = useParams();
  const reservaId = Number(id);

  return Number.isInteger(reservaId) ? (
    <ReservaDetalle id={reservaId} />
  ) : (
    <NoEncontradoPagina />
  );
}
