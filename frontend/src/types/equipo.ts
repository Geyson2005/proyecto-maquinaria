import type { ListaParametros } from "./api";

export type EquipoEstado =
  | "disponible"
  | "alquilado"
  | "mantenimiento"
  | "danado"
  | "inactivo";


export type EstadoEfectivo = EquipoEstado | "reservado";


export type EstadoManual = "disponible" | "mantenimiento" | "inactivo";

export interface EquipoCategoriaReferencia {
  id: number;
  nombre: string;
  esta_activo?: boolean;
}

export interface Equipo {
  id: number;
  codigo: string;
  nombre: string;
  categoria_id: number;
  categoria?: EquipoCategoriaReferencia;
  marca: string;
  modelo: string;
  numero_serie: string | null;
  descripcion: string | null;
  ubicacion: string;
  estado: EquipoEstado;
  etiqueta_estado: string;
  estado_efectivo: EstadoEfectivo;
  etiqueta_estado_efectivo: string;
  tarifa_diaria: string | null;
  creado_por: number;
  actualizado_por: number | null;
  created_at: string;
  updated_at: string;
}

export interface EquipoFormularioValores {
  codigo: string;
  nombre: string;
  categoria_id: string;
  marca: string;
  modelo: string;
  numero_serie: string;
  descripcion: string;
  ubicacion: string;
  tarifa_diaria: string;
}

export interface EquipoDatos {
  codigo: string;
  nombre: string;
  categoria_id: number;
  marca: string;
  modelo: string;
  numero_serie: string | null;
  descripcion: string | null;
  ubicacion: string;
  tarifa_diaria: number | null;
}

export interface EquipoListaParametros extends ListaParametros {
  categoria_id?: string;
  estado?: EquipoEstado | "";
}

export interface CambiarEstadoDatos {
  estado: EstadoManual;
  motivo?: string;
}

export interface Compromiso {
  bloqueo_id: number;
  tipo: "reserva" | "alquiler";
  etiqueta: string;
  desde: string;
  hasta: string | null;
}

export type TipoEventoHistorial =
  | "cambio_estado"
  | "reserva"
  | "alquiler"
  | "devolucion"
  | "mantenimiento";

export interface EventoHistorial {
  id: number;
  tipo: TipoEventoHistorial;
  ocurrido_en: string;
  titulo: string;
  detalle: string | null;
  actor?: { id: number; nombre: string };
  estado_anterior: EquipoEstado | null;
  estado_nuevo: EquipoEstado;
}

export interface HistorialListaParametros {
  equipoId: number;
  tipo?: TipoEventoHistorial | "";
  desde?: string;
  hasta?: string;
  page?: number;
  per_page?: number;
}

export type DisponibilidadFiltro = "" | "disponible" | "indisponible";

export interface DisponibilidadMotivo {
  codigo: string;
  etiqueta: string;
  desde: string | null;
  hasta: string | null;
}

export interface DisponibilidadResultado {
  equipos: {
    id: number;
    codigo: string;
    nombre: string;
    categoria: { id: number; nombre: string } | null;
    estado: EquipoEstado;
    etiqueta_estado: string;
  };
  disponible: boolean;
  motivos: DisponibilidadMotivo[];
}

export interface DisponibilidadParametros extends ListaParametros {
  inicio: string;
  fin: string;
  categoria_id?: string;
  disponibilidad?: DisponibilidadFiltro;
}

export interface EquipoDisponibilidadParametros {
  equipoId: number;
  inicio: string;
  fin: string;
}

export type TipoBloqueCalendario = "reserva" | "alquiler" | "mantenimiento";

export interface BloqueCalendario {
  tipo: TipoBloqueCalendario;
  etiqueta: string;
  inicio: string;
  fin: string;
  sin_fecha_fin: boolean;
}

export interface CalendarioDatos {
  mes: string;
  inicio: string;
  fin: string;
  bloqueos: BloqueCalendario[];
}

export interface CalendarioParametros {
  equipoId: number;
  mes: string;
}

export interface EquipoArchivo {
  id: number;
  equipo_id: number;
  clase: "foto" | "documento";
  nombre_original: string;
  mime: string;
  tamano: number;
  subido_por: number;
  created_at: string;
  url_descarga: string;
}
