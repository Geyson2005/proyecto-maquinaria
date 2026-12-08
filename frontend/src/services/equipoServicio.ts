import type { Paginado } from "../types/api";
import type {
  CambiarEstadoDatos,
  Equipo,
  EquipoListaParametros,
  EquipoDatos,
  EventoHistorial,
  HistorialListaParametros,
} from "../types/equipo";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaEquipo(
  parametros: EquipoListaParametros,
): Promise<Paginado<Equipo>> {
  const { data: datosRespuesta } = await api.get<Paginado<Equipo>>("/v1/equipos", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerEquipo(id: number): Promise<Equipo> {
  const { data: datosRespuesta } = await api.get<{ data: Equipo }>(`/v1/equipos/${id}`);
  return datosRespuesta.data;
}

export async function crearEquipo(
  datos: EquipoDatos,
): Promise<Equipo> {
  const { data: datosRespuesta } = await api.post<{ data: Equipo }>(
    "/v1/equipos",
    datos,
  );
  return datosRespuesta.data;
}

export async function actualizarEquipo(
  id: number,
  datos: EquipoDatos,
): Promise<Equipo> {
  const { data: datosRespuesta } = await api.put<{ data: Equipo }>(
    `/v1/equipos/${id}`,
    datos,
  );
  return datosRespuesta.data;
}

export async function cambiarEquipoEstado(
  id: number,
  datos: CambiarEstadoDatos,
): Promise<Equipo> {
  const { data: datosRespuesta } = await api.patch<{ data: Equipo }>(
    `/v1/equipos/${id}/estado`,
    datos,
  );
  return datosRespuesta.data;
}

export async function listaEquipoHistorial(
  parametros: HistorialListaParametros,
): Promise<Paginado<EventoHistorial>> {
  const { equipoId, ...parametrosConsulta } = parametros;
  const { data: datosRespuesta } = await api.get<Paginado<EventoHistorial>>(
    `/v1/equipos/${equipoId}/historial`,
    {
      params: limpiarParametros(parametrosConsulta),
    },
  );
  return datosRespuesta;
}
