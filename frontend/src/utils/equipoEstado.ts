import type {
  EstadoEfectivo,
  EquipoEstado,
  EstadoManual,
} from "../types/equipo";

export const ETIQUETAS_ESTADO: Record<EstadoEfectivo, string> = {
  disponible: "Disponible",
  reservado: "Reservado",
  alquilado: "Alquilado",
  mantenimiento: "Mantenimiento",
  danado: "Dañado",
  inactivo: "Inactivo",
};

export const ESTILOS_ESTADO: Record<EstadoEfectivo, string> = {
  disponible: "bg-emerald-100 text-emerald-800",
  reservado: "bg-blue-100 text-blue-800",
  alquilado: "bg-amber-100 text-amber-800",
  mantenimiento: "bg-orange-100 text-orange-800",
  danado: "bg-red-100 text-red-800",
  inactivo: "bg-slate-200 text-slate-700",
};


export const OPCIONES_ESTADO: { value: EquipoEstado; etiqueta: string }[] = [
  { value: "disponible", etiqueta: ETIQUETAS_ESTADO.disponible },
  { value: "alquilado", etiqueta: ETIQUETAS_ESTADO.alquilado },
  { value: "mantenimiento", etiqueta: ETIQUETAS_ESTADO.mantenimiento },
  { value: "danado", etiqueta: ETIQUETAS_ESTADO.danado },
  { value: "inactivo", etiqueta: ETIQUETAS_ESTADO.inactivo },
];


export const TRANSICIONES_MANUALES: Record<EquipoEstado, EstadoManual[]> = {
  disponible: ["mantenimiento", "inactivo"],
  alquilado: [],
  mantenimiento: ["disponible", "inactivo"],
  danado: ["inactivo"],
  inactivo: ["disponible"],
};

export function requiereMotivo(estado: EstadoManual): boolean {
  return estado === "mantenimiento" || estado === "inactivo";
}

export function puedeCambiarEstadoManualmente(estado: EquipoEstado): boolean {
  return TRANSICIONES_MANUALES[estado].length > 0;
}
