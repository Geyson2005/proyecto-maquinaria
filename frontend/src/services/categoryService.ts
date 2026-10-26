import type { Paginated } from "../types/api";
import type {
  Category,
  CategoryListParams,
  CategoryPayload,
} from "../types/categories";
import { cleanParams } from "../utils/http";
import { api } from "./api";

export async function listCategories(
  params: CategoryListParams,
): Promise<Paginated<Category>> {
  const { data } = await api.get<Paginated<Category>>("/v1/categories", {
    params: cleanParams(params),
  });
  return data;
}

export async function createCategory(
  payload: CategoryPayload,
): Promise<Category> {
  const { data } = await api.post<{ data: Category }>(
    "/v1/categories",
    payload,
  );
  return data.data;
}

export async function updateCategory(
  id: number,
  payload: CategoryPayload,
): Promise<Category> {
  const { data } = await api.put<{ data: Category }>(
    `/v1/categories/${id}`,
    payload,
  );
  return data.data;
}

export async function setCategoryActive(
  id: number,
  active: boolean,
): Promise<Category> {
  const { data } = await api.patch<{ data: Category }>(
    `/v1/categories/${id}/status`,
    { is_active: active },
  );
  return data.data;
}

export async function deleteCategory(id: number): Promise<void> {
  await api.delete(`/v1/categories/${id}`);
}
