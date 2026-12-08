import type { ListaParametros, Paginado } from "./api";

export type TipoMantenimiento = "preventivo" | "correctivo";
export type EstadoMantenimiento =
  | "programado"
  | "en_curso"
  | "completado"
  | "cancelado";

export interface IncidenciaBloqueante {
  id: number;
  codigo: string;
  estado: string;
}

export interface Mantenimiento {
  id: number;
  codigo: string;
  equipo_id: number;
  equipos?: { id: number; codigo: string; nombre: string };
  incidencia_id: number | null;
  incidencia?: { id: number; codigo: string } | null;
  tipo: TipoMantenimiento;
  etiqueta_tipo: string;
  estado: EstadoMantenimiento;
  etiqueta_estado: string;
  fecha_inicio: string;
  fecha_fin: string | null;
  descripcion: string;
  notas: string | null;
  tecnico?: { id: number; nombre: string } | null;
  iniciado_en: string | null;
  completado_en: string | null;
  notas_cierre: string | null;
  fecha_proximo_mantenimiento: string | null;
  cancelado_en: string | null;
  motivo_cancelacion: string | null;
  equipo_liberado?: boolean;
  incidencias_bloqueantes?: IncidenciaBloqueante[];
  creado_por: number;
  created_at: string;
  updated_at: string;
}

export interface ParametrosListaMantenimientos extends ListaParametros {
  tipo?: TipoMantenimiento | "";
  estado?: EstadoMantenimiento | "";
  equipo_id?: string;
  tecnico_id?: string;
  desde?: string;
  hasta?: string;
}

export interface ParametrosMantenimientoEquipo extends ParametrosListaMantenimientos {
  equipoId: number;
}

export type MantenimientosEquipo = Paginado<Mantenimiento> & {
  fecha_proximo_mantenimiento: string | null;
};

export interface ValoresFormularioMantenimiento {
  equipo_id: string;
  tipo: TipoMantenimiento | "";
  fecha_inicio: string;
  fecha_fin: string;
  descripcion: string;
  notas: string;
  tecnico_id: string;
  incidencia_id: string;
}

export interface DatosMantenimiento {
  equipo_id: number;
  tipo: TipoMantenimiento;
  fecha_inicio: string;
  fecha_fin: string | null;
  descripcion: string;
  notas: string | null;
  tecnico_id: number;
  incidencia_id: number | null;
}

export interface ValoresCierreMantenimiento {
  notas_cierre: string;
  fecha_proximo_mantenimiento: string;
  resolver_incidencia: boolean;
}

export interface DatosCierreMantenimiento {
  notas_cierre: string | null;
  fecha_proximo_mantenimiento: string | null;
  resolver_incidencia: boolean;
}

export interface ConflictoMantenimiento {
  codigo: string;
  etiqueta: string;
  desde: string;
  hasta: string | null;
}
