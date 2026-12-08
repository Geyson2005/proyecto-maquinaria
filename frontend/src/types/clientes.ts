import type { ActivoFiltro, ListaParametros } from "./api";

export type DocumentoTipo = "dni" | "ruc" | "ce" | "pasaporte";

export interface Cliente {
  id: number;
  tipo_documento: DocumentoTipo;
  etiqueta_tipo_documento: string;
  numero_documento: string;
  nombre: string;
  nombre_contacto: string | null;
  telefono: string;
  email: string | null;
  direccion: string | null;
  notas: string | null;
  esta_activo: boolean;
  creado_por: number;
  actualizado_por: number | null;
  created_at: string;
  updated_at: string;
}

export interface ClienteDatos {
  tipo_documento: DocumentoTipo;
  numero_documento: string;
  nombre: string;
  nombre_contacto: string;
  telefono: string;
  email: string;
  direccion: string;
  notas: string;
}

export interface ClienteListaParametros extends ListaParametros {
  esta_activo?: ActivoFiltro;
  tipo_documento?: DocumentoTipo | "";
}


export interface AlquilerResumen {
  id: number;
  codigo: string;
  fecha_inicio: string;
  fecha_devolucion_prevista: string;
  estado: string;
  etiqueta_estado?: string;
  etiqueta_seguimiento?: string;
  detalles?: {
    id: number;
    equipos: { id: number; codigo: string; nombre: string } | null;
  }[];
}

export interface AlquilerListaParametros {
  clienteId: number;
  page?: number;
  per_page?: number;
}
