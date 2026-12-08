import type { Paginado } from "../types/api";
import type {
  DatosCierreMantenimiento,
  ParametrosMantenimientoEquipo,
  MantenimientosEquipo,
  Mantenimiento,
  ParametrosListaMantenimientos,
  DatosMantenimiento,
} from "../types/mantenimiento";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listarMantenimientos(
  parametros: ParametrosListaMantenimientos,
): Promise<Paginado<Mantenimiento>> {
  const { data: datos } = await api.get<Paginado<Mantenimiento>>("/v1/mantenimientos", {
    params: limpiarParametros(parametros),
  });
  return datos;
}

export async function listarMantenimientosEquipo(
  parametros: ParametrosMantenimientoEquipo,
): Promise<MantenimientosEquipo> {
  const { equipoId, ...consulta } = parametros;
  const { data: datos } = await api.get<MantenimientosEquipo>(
    `/v1/equipos/${equipoId}/mantenimientos`,
    {
      params: limpiarParametros(consulta),
    },
  );
  return datos;
}

export async function obtenerMantenimiento(id: number): Promise<Mantenimiento> {
  const { data: datos } = await api.get<{ data: Mantenimiento }>(
    `/v1/mantenimientos/${id}`,
  );
  return datos.data;
}

export async function crearMantenimiento(
  datosEnvio: DatosMantenimiento,
): Promise<Mantenimiento> {
  const { data: datos } = await api.post<{ data: Mantenimiento }>(
    "/v1/mantenimientos",
    datosEnvio,
  );
  return datos.data;
}

export async function iniciarMantenimiento(id: number): Promise<Mantenimiento> {
  const { data: datos } = await api.post<{ data: Mantenimiento }>(
    `/v1/mantenimientos/${id}/iniciar`,
  );
  return datos.data;
}

export async function completarMantenimiento(
  id: number,
  datosEnvio: DatosCierreMantenimiento,
): Promise<Mantenimiento> {
  const { data: datos } = await api.post<{ data: Mantenimiento }>(
    `/v1/mantenimientos/${id}/completar`,
    datosEnvio,
  );
  return datos.data;
}

export async function cancelarMantenimiento(
  id: number,
  motivo: string,
): Promise<Mantenimiento> {
  const { data: datos } = await api.post<{ data: Mantenimiento }>(
    `/v1/mantenimientos/${id}/cancelar`,
    { motivo },
  );
  return datos.data;
}
