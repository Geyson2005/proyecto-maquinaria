import type { Paginado } from "../types/api";
import type {
  DisponibilidadParametros,
  DisponibilidadResultado,
  CalendarioDatos,
  CalendarioParametros,
  EquipoDisponibilidadParametros,
} from "../types/equipo";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaDisponibilidad(
  parametros: DisponibilidadParametros,
): Promise<Paginado<DisponibilidadResultado>> {
  const { data: datosRespuesta } = await api.get<Paginado<DisponibilidadResultado>>(
    "/v1/disponibilidad",
    { params: limpiarParametros(parametros) },
  );
  return datosRespuesta;
}

export async function obtenerEquipoDisponibilidad(
  parametros: EquipoDisponibilidadParametros,
): Promise<DisponibilidadResultado> {
  const { equipoId, ...parametrosConsulta } = parametros;
  const { data: datosRespuesta } = await api.get<{ data: DisponibilidadResultado }>(
    `/v1/equipos/${equipoId}/disponibilidad`,
    {
      params: parametrosConsulta,
    },
  );
  return datosRespuesta.data;
}

export async function obtenerEquipoCalendario(
  parametros: CalendarioParametros,
): Promise<CalendarioDatos> {
  const { equipoId, mes } = parametros;
  const { data: datosRespuesta } = await api.get<{ data: CalendarioDatos }>(
    `/v1/equipos/${equipoId}/calendario`,
    {
      params: { mes },
    },
  );
  return datosRespuesta.data;
}
