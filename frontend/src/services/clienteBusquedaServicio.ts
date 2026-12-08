import type { Paginado } from "../types/api";
import type { ClienteOpcion } from "../types/alquileres";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export interface ClienteOpcionParametros {
  per_page?: number;
  esta_activo?: string;
  search?: string;
}


export async function listaClienteOpciones(
  parametros: ClienteOpcionParametros,
): Promise<Paginado<ClienteOpcion>> {
  const { data: datosRespuesta } = await api.get<Paginado<ClienteOpcion>>("/v1/clientes", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}
