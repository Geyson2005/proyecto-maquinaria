export interface CantidadPorEstadoEquipo {
  estado: string;
  etiqueta: string;
  cantidad: number;
}

export interface EquiposPanel {
  total: number;
  por_estado: CantidadPorEstadoEquipo[];
}

export interface AlquileresPanel {
  pendiente_entrega: number;
  activo: number;
  proximo_vencer: number;
  atrasado: number;
}

export interface AlquilerPendientePanel {
  alquiler_id: number;
  codigo: string;
  cliente: string;
  monto_total: string;
  total_pagado: string;
  saldo: string;
}

export interface PagosPanel {
  total_por_cobrar: string;
  alquileres_con_saldo: number;
  pendientes: AlquilerPendientePanel[];
  cobrado_en_periodo: string;
  pagos_en_periodo: number;
}

export interface DetalleMantenimientoPanel {
  id: number;
  codigo: string;
  equipos: { id: number; codigo: string; nombre: string };
  tipo: string;
  etiqueta_tipo: string;
  estado: string;
  etiqueta_estado: string;
  fecha_inicio: string;
  fecha_fin: string | null;
  tecnico: string | null;
}

export interface ProximoMantenimientoPanel {
  equipo_id: number;
  codigo: string;
  nombre: string;
  fecha_proximo_mantenimiento: string;
}

export interface MantenimientosPanel {
  programado: number;
  en_curso: number;
  incidencias_abiertas: number;
  activo: DetalleMantenimientoPanel[];
  proximos: ProximoMantenimientoPanel[];
}

export interface Panel {
  generado_en: string;
  periodo: { desde: string; hasta: string };
  equipos: EquiposPanel;
  alquileres?: AlquileresPanel;
  pagos?: PagosPanel;
  mantenimiento?: MantenimientosPanel;
}

export interface ParametrosPanel {
  desde?: string;
  hasta?: string;
}
