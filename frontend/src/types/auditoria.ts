import type { ListaParametros } from "./api";

export interface AuditoriaRegistro {
  id: number;
  usuario: { id: number; nombre: string } | null;
  accion: string;
  tipo_entidad: string;
  entidad_id: number | null;
  valores_anteriores: Record<string, unknown> | null;
  valores_nuevos: Record<string, unknown> | null;
  ip: string | null;
  created_at: string;
}

export interface AuditoriaListaParametros extends ListaParametros {
  usuario_id?: string;
  accion?: string;
  tipo_entidad?: string;
  desde?: string;
  hasta?: string;
}
