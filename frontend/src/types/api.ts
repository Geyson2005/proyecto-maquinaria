export interface PaginacionMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface Paginado<T> {
  data: T[];
  meta: PaginacionMeta;
}

export interface CuerpoErrorApi {
  message?: string;
  codigo?: string;
  errors?: Record<string, string[]>;
}

export interface ListaParametros {
  page?: number;
  per_page?: number;
  busqueda?: string;
}

export type ActivoFiltro = "" | "1" | "0";
