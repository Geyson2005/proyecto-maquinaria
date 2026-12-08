import type {
  AlquilerSolicitud,
  SolicitudDetalle,
  SolicitudEstado,
  ReservaEstado,
} from "../types/alquileres";

export const ETIQUETAS_ESTADO_SOLICITUD: Record<SolicitudEstado, string> = {
  pendiente: "Pendiente",
  aprobada: "Aprobada",
  rechazada: "Rechazada",
  cancelado: "Cancelada",
};

export const ESTILOS_ESTADO_SOLICITUD: Record<SolicitudEstado, string> = {
  pendiente: "bg-amber-100 text-amber-800",
  aprobada: "bg-emerald-100 text-emerald-800",
  rechazada: "bg-red-100 text-red-800",
  cancelado: "bg-slate-200 text-slate-700",
};

export const OPCIONES_ESTADO_SOLICITUD = (
  Object.keys(ETIQUETAS_ESTADO_SOLICITUD) as SolicitudEstado[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_ESTADO_SOLICITUD[valor],
}));

export const ETIQUETAS_ESTADO_RESERVA: Record<ReservaEstado, string> = {
  activo: "Activa",
  cancelado: "Cancelada",
  convertida: "Convertida",
  vencida: "Vencida",
};

export const ESTILOS_ESTADO_RESERVA: Record<ReservaEstado, string> = {
  activo: "bg-blue-100 text-blue-800",
  cancelado: "bg-slate-200 text-slate-700",
  convertida: "bg-emerald-100 text-emerald-800",
  vencida: "bg-orange-100 text-orange-800",
};

export const OPCIONES_ESTADO_RESERVA = (
  Object.keys(ETIQUETAS_ESTADO_RESERVA) as ReservaEstado[]
).map((valor) => ({ value: valor, etiqueta: ETIQUETAS_ESTADO_RESERVA[valor] }));


export function puedeEditarSolicitud(estado: SolicitudEstado): boolean {
  return estado === "pendiente";
}

export function puedeDecidirSolicitud(estado: SolicitudEstado): boolean {
  return estado === "pendiente";
}

export function puedeCancelarSolicitud(estado: SolicitudEstado): boolean {
  return estado === "pendiente" || estado === "aprobada";
}


export function puedeCancelarReserva(estado: ReservaEstado): boolean {
  return estado === "activo";
}

export function tieneVigenteReserva(
  solicitud: Pick<AlquilerSolicitud, "reservas">,
): boolean {
  return (solicitud.reservas ?? []).some(
    (detalle) => detalle.estado === "activo" || detalle.estado === "convertida",
  );
}


export function puedeReservar(
  solicitud: Pick<AlquilerSolicitud, "estado" | "reservas" | "cliente_id">,
): boolean {
  return solicitud.cliente_id !== null && solicitud.estado === "aprobada" && !tieneVigenteReserva(solicitud);
}

export function solicitanteEtiqueta(
  solicitud: Pick<AlquilerSolicitud, "cliente" | "prospecto">,
): string {
  if (solicitud.cliente) {
    return solicitud.cliente.nombre;
  }

  return solicitud.prospecto?.nombre ? `${solicitud.prospecto.nombre} (prospecto)` : "—";
}

export function resumirDetalles(detalles: SolicitudDetalle[] | undefined): string {
  if (!detalles || detalles.length === 0) {
    return "—";
  }

  return detalles
    .map((detalle) =>
      detalle.equipos
        ? detalle.equipos.codigo
        : `${detalle.categoria?.nombre ?? "Categoría"} ×${detalle.cantidad}`,
    )
    .join(", ");
}
