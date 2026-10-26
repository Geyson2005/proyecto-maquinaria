import type { ActiveFilter, ListParams } from "./api";

export interface Category {
  id: number;
  name: string;
  description: string | null;
  is_active: boolean;
  equipment_count: number;
  created_at: string;
  updated_at: string;
}

export interface CategoryPayload {
  name: string;
  description: string;
}

export interface CategoryListParams extends ListParams {
  is_active?: ActiveFilter;
}
