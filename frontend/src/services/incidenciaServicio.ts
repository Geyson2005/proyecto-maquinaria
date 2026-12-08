import type { Paginado } from "../types/api";
import type {
  Incidencia,
  IncidenciaListaParametros,
  IncidenciaDatos,
} from "../types/alquilerOperaciones";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaIncidencias(
  parametros: IncidenciaListaParametros,
): Promise<Paginado<Incidencia>> {
  const { data: datosRespuesta } = await api.get<Paginado<Incidencia>>("/v1/incidencias", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerIncidencia(id: number): Promise<Incidencia> {
  const { data: datosRespuesta } = await api.get<{ data: Incidencia }>(`/v1/incidencias/${id}`);
  return datosRespuesta.data;
}

export async function crearIncidencia(
  datos: IncidenciaDatos,
): Promise<Incidencia> {
  const { data: datosRespuesta } = await api.post<{ data: Incidencia }>("/v1/incidencias", datos);
  return datosRespuesta.data;
}

export async function revisarIncidencia(id: number): Promise<Incidencia> {
  const { data: datosRespuesta } = await api.post<{ data: Incidencia }>(
    `/v1/incidencias/${id}/revisar`,
  );
  return datosRespuesta.data;
}

export async function resolverIncidencia(
  id: number,
  resolucionNotas: string,
): Promise<Incidencia> {
  const { data: datosRespuesta } = await api.post<{ data: Incidencia }>(
    `/v1/incidencias/${id}/resolver`,
    {
      notas_resolucion: resolucionNotas,
    },
  );
  return datosRespuesta.data;
}
