export interface PaginationMeta {
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

export interface Paginated<T> {
  data: T[];
  meta: PaginationMeta;
}

export interface ApiErrorBody {
  message?: string;
  code?: string;
  errors?: Record<string, string[]>;
}

export interface ListParams {
  page?: number;
  per_page?: number;
  search?: string;
}

export type ActiveFilter = "" | "1" | "0";
