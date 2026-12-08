import type {
  EquipoCondicion,
  IncidenciaGravedad,
  IncidenciaEstado,
  IncidenciaTipo,
  Alquiler,
  AlquilerDetalle,
  AlquilerDetalleEstado,
  AlquilerEstado,
  DevolucionResultado,
  SeguimientoEstado,
} from "../types/alquilerOperaciones";

export const ETIQUETAS_ESTADO_ALQUILER: Record<AlquilerEstado, string> = {
  pendiente_entrega: "Pendiente de entrega",
  activo: "Activo",
  finalizado: "Finalizado",
  cancelado: "Cancelado",
};

export const ETIQUETAS_SEGUIMIENTO: Record<SeguimientoEstado, string> = {
  pendiente: "Pendiente",
  activo: "Activo",
  proximo_vencer: "Próximo a vencer",
  atrasado: "Vencido",
  finalizado: "Finalizado",
  cancelado: "Cancelado",
};

export const ESTILOS_SEGUIMIENTO: Record<SeguimientoEstado, string> = {
  pendiente: "bg-slate-200 text-slate-700",
  activo: "bg-emerald-100 text-emerald-800",
  proximo_vencer: "bg-amber-100 text-amber-800",
  atrasado: "bg-red-100 text-red-800",
  finalizado: "bg-blue-100 text-blue-800",
  cancelado: "bg-slate-200 text-slate-600",
};

export const OPCIONES_SEGUIMIENTO = (
  Object.keys(ETIQUETAS_SEGUIMIENTO) as SeguimientoEstado[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_SEGUIMIENTO[valor],
}));

export const ETIQUETAS_ESTADO_DETALLE: Record<AlquilerDetalleEstado, string> = {
  pendiente_entrega: "Pendiente de entrega",
  entregado: "Entregado",
  devuelto: "Devuelto",
};

export const ESTILOS_ESTADO_DETALLE: Record<AlquilerDetalleEstado, string> = {
  pendiente_entrega: "bg-slate-200 text-slate-700",
  entregado: "bg-amber-100 text-amber-800",
  devuelto: "bg-emerald-100 text-emerald-800",
};

export const ETIQUETAS_CONDICION: Record<EquipoCondicion, string> = {
  bueno: "Buena",
  regular: "Regular",
  malo: "Deficiente",
};

export const OPCIONES_CONDICION = (
  Object.keys(ETIQUETAS_CONDICION) as EquipoCondicion[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_CONDICION[valor],
}));

export const ETIQUETAS_RESULTADO: Record<DevolucionResultado, string> = {
  bueno: "Buen estado",
  requiere_mantenimiento: "Requiere mantenimiento",
  danado: "Dañado",
};

export const OPCIONES_RESULTADO = (
  Object.keys(ETIQUETAS_RESULTADO) as DevolucionResultado[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_RESULTADO[valor],
}));

export const ETIQUETAS_ESTADO_INCIDENCIA: Record<IncidenciaEstado, string> = {
  abierta: "Abierta",
  en_revision: "En revisión",
  resuelta: "Resuelta",
};

export const ESTILOS_ESTADO_INCIDENCIA: Record<IncidenciaEstado, string> = {
  abierta: "bg-red-100 text-red-800",
  en_revision: "bg-amber-100 text-amber-800",
  resuelta: "bg-emerald-100 text-emerald-800",
};

export const OPCIONES_ESTADO_INCIDENCIA = (
  Object.keys(ETIQUETAS_ESTADO_INCIDENCIA) as IncidenciaEstado[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_ESTADO_INCIDENCIA[valor],
}));

export const ETIQUETAS_TIPO_INCIDENCIA: Record<IncidenciaTipo, string> = {
  dano: "Daño",
  pieza_faltante: "Faltante",
  falla_funcionamiento: "Falla de funcionamiento",
  otro: "Otro",
};

export const OPCIONES_TIPO_INCIDENCIA = (
  Object.keys(ETIQUETAS_TIPO_INCIDENCIA) as IncidenciaTipo[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_TIPO_INCIDENCIA[valor],
}));

export const ETIQUETAS_GRAVEDAD: Record<IncidenciaGravedad, string> = {
  baja: "Leve",
  media: "Media",
  alta: "Alta",
  critica: "Crítica",
};

export const OPCIONES_GRAVEDAD = (
  Object.keys(ETIQUETAS_GRAVEDAD) as IncidenciaGravedad[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_GRAVEDAD[valor],
}));

export function esperaTexto(dias: number): string {
  return dias === 1 ? "1 día de atraso" : `${dias} días de atraso`;
}


export function seguimientoTexto(
  estado: SeguimientoEstado,
  etiqueta: string,
  diasAtraso: number,
): string {
  return estado === "atrasado" && diasAtraso > 0
    ? `${etiqueta}: ${esperaTexto(diasAtraso)}`
    : etiqueta;
}

export function pendienteDetalles(alquiler: Pick<Alquiler, "detalles">): AlquilerDetalle[] {
  return (alquiler.detalles ?? []).filter(
    (detalle) => detalle.estado === "pendiente_entrega",
  );
}

export function entregadoDetalles(alquiler: Pick<Alquiler, "detalles">): AlquilerDetalle[] {
  return (alquiler.detalles ?? []).filter((detalle) => detalle.estado === "entregado");
}


export function puedeEntregar(alquiler: Pick<Alquiler, "estado" | "detalles">): boolean {
  return (
    alquiler.estado === "pendiente_entrega" && pendienteDetalles(alquiler).length > 0
  );
}


export function puedeDevolucion(alquiler: Pick<Alquiler, "estado" | "detalles">): boolean {
  return alquiler.estado === "activo" && entregadoDetalles(alquiler).length > 0;
}


export function puedeCancelarAlquiler(
  alquiler: Pick<Alquiler, "estado" | "detalles">,
): boolean {
  return (
    alquiler.estado === "pendiente_entrega" &&
    (alquiler.detalles ?? []).every((detalle) => detalle.estado === "pendiente_entrega")
  );
}

export function puedeRevisarIncidencia(estado: IncidenciaEstado): boolean {
  return estado === "abierta";
}

export function puedeResolverIncidencia(estado: IncidenciaEstado): boolean {
  return estado !== "resuelta";
}

export function solicitanteNombre(alquiler: Pick<Alquiler, "cliente">): string {
  return alquiler.cliente?.nombre ?? "—";
}

export function resumirEquipo(detalles: AlquilerDetalle[] | undefined): string {
  const codigos = (detalles ?? [])
    .map((detalle) => detalle.equipos?.codigo)
    .filter((codigo): codigo is string => Boolean(codigo));

  return codigos.length === 0 ? "—" : codigos.join(", ");
}
