import type { SolicitudEstado, ReservaEstado } from "../types/alquileres";
import {
  ETIQUETAS_ESTADO_SOLICITUD,
  ESTILOS_ESTADO_SOLICITUD,
  ETIQUETAS_ESTADO_RESERVA,
  ESTILOS_ESTADO_RESERVA,
} from "../utils/alquilerEstado";

const BASE =
  "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium";

export function SolicitudEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: SolicitudEstado;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_ESTADO_SOLICITUD[estado]}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_SOLICITUD[estado]}
    </span>
  );
}

export function ReservaEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: ReservaEstado;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_ESTADO_RESERVA[estado]}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_RESERVA[estado]}
    </span>
  );
}
