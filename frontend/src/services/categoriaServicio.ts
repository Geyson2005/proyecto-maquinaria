import type { Paginado } from "../types/api";
import type {
  Categoria,
  CategoriaListaParametros,
  CategoriaDatos,
} from "../types/categorias";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaCategorias(
  parametros: CategoriaListaParametros,
): Promise<Paginado<Categoria>> {
  const { data: datosRespuesta } = await api.get<Paginado<Categoria>>("/v1/categorias", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function crearCategoria(
  datos: CategoriaDatos,
): Promise<Categoria> {
  const { data: datosRespuesta } = await api.post<{ data: Categoria }>(
    "/v1/categorias",
    datos,
  );
  return datosRespuesta.data;
}

export async function actualizarCategoria(
  id: number,
  datos: CategoriaDatos,
): Promise<Categoria> {
  const { data: datosRespuesta } = await api.put<{ data: Categoria }>(
    `/v1/categorias/${id}`,
    datos,
  );
  return datosRespuesta.data;
}

export async function establecerCategoriaActivo(
  id: number,
  activo: boolean,
): Promise<Categoria> {
  const { data: datosRespuesta } = await api.patch<{ data: Categoria }>(
    `/v1/categorias/${id}/estado`,
    { esta_activo: activo },
  );
  return datosRespuesta.data;
}

export async function eliminarCategoria(id: number): Promise<void> {
  await api.delete(`/v1/categorias/${id}`);
}
