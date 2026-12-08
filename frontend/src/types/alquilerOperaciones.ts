import type { ListaParametros } from "./api";
import type { ClienteReferencia, UsuarioReferencia } from "./alquileres";

export type AlquilerEstado =
  | "pendiente_entrega"
  | "activo"
  | "finalizado"
  | "cancelado";
export type SeguimientoEstado =
  | "pendiente"
  | "activo"
  | "proximo_vencer"
  | "atrasado"
  | "finalizado"
  | "cancelado";
export type AlquilerDetalleEstado = "pendiente_entrega" | "entregado" | "devuelto";
export type EquipoCondicion = "bueno" | "regular" | "malo";
export type DevolucionResultado = "bueno" | "requiere_mantenimiento" | "danado";
export type IncidenciaEstado = "abierta" | "en_revision" | "resuelta";
export type IncidenciaTipo = "dano" | "pieza_faltante" | "falla_funcionamiento" | "otro";
export type IncidenciaGravedad = "baja" | "media" | "alta" | "critica";

export interface EquipoReferencia {
  id: number;
  codigo: string;
  nombre: string;
}

export interface AlquilerDetalle {
  id: number;
  equipo_id: number;
  equipos: EquipoReferencia | null;
  estado: AlquilerDetalleEstado;
  etiqueta_estado: string;
  fecha_entrega: string | null;
  fecha_devolucion: string | null;
}

export interface EntregaLinea {
  equipos: EquipoReferencia | null;
  condicion: EquipoCondicion;
  etiqueta_condicion: string;
  accesorios: string | null;
  observaciones: string | null;
}

export interface RegistroEntrega {
  id: number;
  fecha_entrega: string;
  nombre_receptor: string | null;
  notas: string | null;
  responsable_entrega: UsuarioReferencia | null;
  detalles: EntregaLinea[];
}

export interface DevolucionLinea {
  equipos: EquipoReferencia | null;
  condicion: EquipoCondicion;
  etiqueta_condicion: string;
  resultado: DevolucionResultado;
  etiqueta_resultado: string;
  accesorios: string | null;
  elementos_faltantes: string | null;
  descripcion_dano: string | null;
  observaciones: string | null;
}

export interface RegistroDevolucion {
  id: number;
  fecha_devolucion: string;
  notas: string | null;
  responsable_registro: UsuarioReferencia | null;
  detalles: DevolucionLinea[];
}

export interface AlquilerIncidenciaReferencia {
  id: number;
  codigo: string;
  equipo_id: number;
  estado: IncidenciaEstado;
  etiqueta_estado: string;
}

export interface Alquiler {
  id: number;
  codigo: string;
  reserva_id: number | null;
  reserva?: { id: number; codigo: string } | null;
  solicitud_alquiler_id: number | null;
  solicitud_alquiler?: { id: number; codigo: string } | null;
  cliente_id: number;
  cliente?: ClienteReferencia;
  fecha_inicio: string;
  fecha_devolucion_prevista: string;
  estado: AlquilerEstado;
  etiqueta_estado: string;
  estado_seguimiento: SeguimientoEstado;
  etiqueta_seguimiento: string;
  dias_atraso: number;
  monto_total: string;
  origen_monto: "manual" | "calculado";
  completado_en: string | null;
  cancelado_en: string | null;
  cancelado_por: number | null;
  motivo_cancelacion: string | null;
  detalles?: AlquilerDetalle[];
  entregas?: RegistroEntrega[];
  devoluciones?: RegistroDevolucion[];
  incidencias?: AlquilerIncidenciaReferencia[];
  creado_por: number;
  created_at: string;
  updated_at: string;
}

export interface AlquilerListaParametros extends ListaParametros {
  estado_seguimiento?: SeguimientoEstado | "";
  cliente_id?: string;
  desde?: string;
  hasta?: string;
}

export interface AlquilerDatos {
  reserva_id?: number;
  cliente_id?: number;
  fecha_inicio?: string;
  fecha_devolucion_prevista?: string;
  ids_equipos?: number[];
  monto_total?: number | null;
}

export interface EntregaDatos {
  fecha_entrega: string;
  nombre_receptor: string | null;
  notas: string | null;
  detalles: {
    equipo_id: number;
    condicion: EquipoCondicion;
    accesorios: string | null;
    observaciones: string | null;
  }[];
}

export interface DevolucionDatos {
  fecha_devolucion: string;
  notas: string | null;
  detalles: {
    equipo_id: number;
    condicion: EquipoCondicion;
    resultado: DevolucionResultado;
    accesorios: string | null;
    elementos_faltantes: string | null;
    descripcion_dano: string | null;
    observaciones: string | null;
  }[];
}


export interface DetalleNoEntregable {
  equipo_id: number;
  codigo: string;
  nombre: string;
  motivo: string;
}

export interface EntregaLineaBorrador {
  equipo_id: number;
  codigo: string;
  nombre: string;
  seleccionado: boolean;
  condicion: EquipoCondicion;
  accesorios: string;
  observaciones: string;
}

export interface EntregaFormularioValores {
  fecha_entrega: string;
  nombre_receptor: string;
  notas: string;
  lineas: EntregaLineaBorrador[];
}

export interface DevolucionLineaBorrador {
  equipo_id: number;
  codigo: string;
  nombre: string;
  fecha_entrega: string | null;
  seleccionado: boolean;
  condicion: EquipoCondicion;
  resultado: DevolucionResultado;
  accesorios: string;
  elementos_faltantes: string;
  descripcion_dano: string;
  observaciones: string;
}

export interface DevolucionFormularioValores {
  fecha_devolucion: string;
  notas: string;
  lineas: DevolucionLineaBorrador[];
}

export interface ValoresFormularioAlquilerDirecto {
  cliente_id: string;
  fecha_inicio: string;
  fecha_devolucion_prevista: string;
  ids_equipos: number[];
  monto_total: string;
}

export interface Incidencia {
  id: number;
  codigo: string;
  equipo_id: number;
  equipos?: EquipoReferencia;
  alquiler_id: number | null;
  alquiler?: { id: number; codigo: string } | null;
  detalle_devolucion_id: number | null;
  tipo: IncidenciaTipo;
  etiqueta_tipo: string;
  gravedad: IncidenciaGravedad;
  etiqueta_gravedad: string;
  descripcion: string;
  estado: IncidenciaEstado;
  etiqueta_estado: string;
  bloquea_disponibilidad: boolean;
  origen: "manual" | "devolucion";
  reportador?: UsuarioReferencia;
  revisor?: UsuarioReferencia | null;
  revisado_en: string | null;
  notas_resolucion: string | null;
  responsable_resolucion?: UsuarioReferencia | null;
  resuelto_en: string | null;
  created_at: string;
  updated_at: string;
}

export interface IncidenciaListaParametros extends ListaParametros {
  estado?: IncidenciaEstado | "";
  tipo?: IncidenciaTipo | "";
  gravedad?: IncidenciaGravedad | "";
  equipo_id?: string;
}

export interface IncidenciaFormularioValores {
  equipo_id: string;
  tipo: IncidenciaTipo | "";
  gravedad: IncidenciaGravedad | "";
  descripcion: string;
}

export interface IncidenciaDatos {
  equipo_id: number;
  tipo: IncidenciaTipo;
  gravedad: IncidenciaGravedad;
  descripcion: string;
}


export interface ReferenciaIncidenciaAbierta {
  id: number;
  codigo: string;
  estado: string;
}
