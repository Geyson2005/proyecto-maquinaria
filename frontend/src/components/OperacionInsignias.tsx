import type {
  IncidenciaEstado,
  AlquilerDetalleEstado,
  AlquilerEstado,
  SeguimientoEstado,
} from "../types/alquilerOperaciones";
import {
  ETIQUETAS_ESTADO_INCIDENCIA,
  ESTILOS_ESTADO_INCIDENCIA,
  ETIQUETAS_ESTADO_DETALLE,
  ESTILOS_ESTADO_DETALLE,
  ETIQUETAS_ESTADO_ALQUILER,
  ESTILOS_SEGUIMIENTO,
  seguimientoTexto,
} from "../utils/operacionEstado";

const BASE =
  "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium";

interface PropiedadesSeguimientoInsignia {
  estado: SeguimientoEstado;
  etiqueta: string;
  diasAtraso?: number;
}


export function SeguimientoInsignia({
  estado,
  etiqueta,
  diasAtraso = 0,
}: PropiedadesSeguimientoInsignia) {
  return (
    <span className={`${BASE} ${ESTILOS_SEGUIMIENTO[estado]}`}>
      {seguimientoTexto(estado, etiqueta, diasAtraso)}
    </span>
  );
}

export function AlquilerEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: AlquilerEstado;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} bg-slate-100 text-slate-700`}>
      {etiqueta ?? ETIQUETAS_ESTADO_ALQUILER[estado]}
    </span>
  );
}

export function DetalleEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: AlquilerDetalleEstado;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_ESTADO_DETALLE[estado]}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_DETALLE[estado]}
    </span>
  );
}

export function IncidenciaEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: IncidenciaEstado;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_ESTADO_INCIDENCIA[estado]}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_INCIDENCIA[estado]}
    </span>
  );
}
