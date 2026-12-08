import type { ActivoFiltro, ListaParametros } from "./api";

export interface Categoria {
  id: number;
  nombre: string;
  descripcion: string | null;
  esta_activo: boolean;
  cantidad_equipos: number;
  created_at: string;
  updated_at: string;
}

export interface CategoriaDatos {
  nombre: string;
  descripcion: string;
}

export interface CategoriaListaParametros extends ListaParametros {
  esta_activo?: ActivoFiltro;
}
