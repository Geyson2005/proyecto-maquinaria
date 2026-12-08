import type { ListaParametros } from "./api";
import type { DisponibilidadMotivo } from "./equipo";

export type SolicitudEstado = "pendiente" | "aprobada" | "rechazada" | "cancelado";
export type SolicitudOrigen = "interno" | "asistente";
export type ReservaEstado =
  | "activo"
  | "cancelado"
  | "convertida"
  | "vencida";

export interface ClienteReferencia {
  id: number;
  nombre: string;
  tipo_documento: string;
  numero_documento: string;
}

export interface UsuarioReferencia {
  id: number;
  nombre: string;
}

export interface SolicitudDetalle {
  id: number;
  equipo_id: number | null;
  equipos: { id: number; codigo: string; nombre: string } | null;
  categoria_id: number | null;
  categoria: { id: number; nombre: string } | null;
  cantidad: number;
}

export interface AlquilerSolicitud {
  id: number;
  codigo: string;
  cliente_id: number | null;
  cliente?: ClienteReferencia | null;
  prospecto: {
    nombre: string | null;
    documento: string | null;
    telefono: string | null;
    email: string | null;
  } | null;
  inicio_solicitado: string;
  fin_solicitado: string;
  estado: SolicitudEstado;
  etiqueta_estado: string;
  origen: SolicitudOrigen;
  etiqueta_origen: string;
  notas: string | null;
  motivo_decision: string | null;
  decidido_en: string | null;
  responsable_decision?: UsuarioReferencia | null;
  creador?: UsuarioReferencia;
  detalles?: SolicitudDetalle[];
  reservas?: {
    id: number;
    codigo: string;
    estado: ReservaEstado;
    etiqueta_estado: string;
  }[];
  creado_por: number;
  actualizado_por: number | null;
  created_at: string;
  updated_at: string;
}

export type DetalleClase = "equipos" | "categoria";

export interface DetalleBorrador {
  key: string;
  clase: DetalleClase;
  equipo_id: string;
  categoria_id: string;
  cantidad: string;
}

export interface SolicitudFormularioValores {
  cliente_id: string;
  inicio_solicitado: string;
  fin_solicitado: string;
  notas: string;
  detalles: DetalleBorrador[];
}

export interface SolicitudDetalleDatos {
  equipo_id?: number;
  categoria_id?: number;
  cantidad?: number;
}

export interface AlquilerSolicitudDatos {
  cliente_id: number;
  inicio_solicitado: string;
  fin_solicitado: string;
  notas: string | null;
  detalles: SolicitudDetalleDatos[];
}

export interface AlquilerSolicitudListaParametros extends ListaParametros {
  estado?: SolicitudEstado | "";
  origen?: SolicitudOrigen | "";
  desde?: string;
  hasta?: string;
}

export interface Reserva {
  id: number;
  codigo: string;
  solicitud_alquiler_id: number | null;
  solicitud_alquiler?: { id: number; codigo: string } | null;
  cliente_id: number;
  cliente?: ClienteReferencia;
  fecha_inicio: string;
  fecha_fin: string;
  estado: ReservaEstado;
  etiqueta_estado: string;
  vence_en: string | null;
  cancelado_en: string | null;
  cancelado_por: number | null;
  cancelador?: UsuarioReferencia | null;
  motivo_cancelacion: string | null;
  detalles?: {
    id: number;
    equipo_id: number;
    equipos: { id: number; codigo: string; nombre: string } | null;
  }[];
  creado_por: number;
  created_at: string;
  updated_at: string;
}

export interface ReservaDatos {
  solicitud_alquiler_id?: number;
  cliente_id?: number;
  fecha_inicio?: string;
  fecha_fin?: string;
  ids_equipos?: number[];
  vence_en?: string | null;
}

export interface ReservaListaParametros extends ListaParametros {
  estado?: ReservaEstado | "";
  desde?: string;
  hasta?: string;
}

export interface ParametrosListaCancelaciones extends ListaParametros {
  desde?: string;
  hasta?: string;
}


export interface IndisponibleDetalle {
  equipo_id?: number;
  categoria_id?: number;
  codigo?: string;
  nombre: string;
  solicitado?: number;
  disponible?: number;
  motivos: DisponibilidadMotivo[];
}

export interface CotizacionLinea {
  codigo: string;
  nombre: string;
  cantidad: number;
  tarifa_diaria: string;
  dias: number;
  subtotal: string;
}

export interface Cotizacion {
  codigo_solicitud: string;
  inicio: string;
  fin: string;
  dias: number;
  lineas: CotizacionLinea[];
  no_calculable: { codigo?: string; nombre: string; motivo: string }[];
  total: string;
  completa: boolean;
}

export interface ClienteOpcion {
  id: number;
  nombre: string;
  numero_documento: string;
  esta_activo: boolean;
}
