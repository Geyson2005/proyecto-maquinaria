import type {
  Mantenimiento,
  EstadoMantenimiento,
  TipoMantenimiento,
} from "../types/mantenimiento";
import { formatoFecha, formatoPeriodo } from "./fechas";

export const ETIQUETAS_TIPO_MANTENIMIENTO: Record<TipoMantenimiento, string> = {
  preventivo: "Preventivo",
  correctivo: "Correctivo",
};

export const OPCIONES_TIPO_MANTENIMIENTO = (
  Object.keys(ETIQUETAS_TIPO_MANTENIMIENTO) as TipoMantenimiento[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_TIPO_MANTENIMIENTO[valor],
}));

export const ETIQUETAS_ESTADO_MANTENIMIENTO: Record<EstadoMantenimiento, string> = {
  programado: "Programado",
  en_curso: "En curso",
  completado: "Completado",
  cancelado: "Cancelado",
};

export const ESTILOS_ESTADO_MANTENIMIENTO: Record<EstadoMantenimiento, string> = {
  programado: "bg-slate-200 text-slate-700",
  en_curso: "bg-amber-100 text-amber-800",
  completado: "bg-emerald-100 text-emerald-800",
  cancelado: "bg-slate-200 text-slate-600",
};

export const OPCIONES_ESTADO_MANTENIMIENTO = (
  Object.keys(ETIQUETAS_ESTADO_MANTENIMIENTO) as EstadoMantenimiento[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_ESTADO_MANTENIMIENTO[valor],
}));

export function puedeIniciarMantenimiento(estado: EstadoMantenimiento): boolean {
  return estado === "programado";
}

export function puedeCompletarMantenimiento(estado: EstadoMantenimiento): boolean {
  return estado === "en_curso";
}

export function puedeCancelarMantenimiento(estado: EstadoMantenimiento): boolean {
  return estado === "programado";
}

export function esEstadoMantenimiento(
  valor: string | null,
): valor is EstadoMantenimiento {
  return (
    valor !== null && Object.keys(ETIQUETAS_ESTADO_MANTENIMIENTO).includes(valor)
  );
}

export function esTipoMantenimiento(
  valor: string | null,
): valor is TipoMantenimiento {
  return valor !== null && Object.keys(ETIQUETAS_TIPO_MANTENIMIENTO).includes(valor);
}

export function periodoMantenimiento(
  mantenimiento: Pick<Mantenimiento, "fecha_inicio" | "fecha_fin">,
): string {
  return mantenimiento.fecha_fin
    ? formatoPeriodo(mantenimiento.fecha_inicio, mantenimiento.fecha_fin)
    : `Desde ${formatoFecha(mantenimiento.fecha_inicio)} (sin fecha de fin)`;
}
