import type { Paginado } from "../types/api";
import type {
  EntregaDatos,
  Alquiler,
  AlquilerListaParametros,
  AlquilerDatos,
  DevolucionDatos,
} from "../types/alquilerOperaciones";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaAlquileres(
  parametros: AlquilerListaParametros,
): Promise<Paginado<Alquiler>> {
  const { data: datosRespuesta } = await api.get<Paginado<Alquiler>>("/v1/alquileres", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerAlquiler(id: number): Promise<Alquiler> {
  const { data: datosRespuesta } = await api.get<{ data: Alquiler }>(`/v1/alquileres/${id}`);
  return datosRespuesta.data;
}

export async function crearAlquiler(datos: AlquilerDatos): Promise<Alquiler> {
  const { data: datosRespuesta } = await api.post<{ data: Alquiler }>("/v1/alquileres", datos);
  return datosRespuesta.data;
}

export async function cancelarAlquiler(
  id: number,
  motivo: string,
): Promise<Alquiler> {
  const { data: datosRespuesta } = await api.post<{ data: Alquiler }>(
    `/v1/alquileres/${id}/cancelar`,
    { motivo },
  );
  return datosRespuesta.data;
}

export async function registrarEntrega(
  id: number,
  datos: EntregaDatos,
): Promise<Alquiler> {
  const { data: datosRespuesta } = await api.post<{ data: Alquiler }>(
    `/v1/alquileres/${id}/entregas`,
    datos,
  );
  return datosRespuesta.data;
}

export async function registrarDevolucion(
  id: number,
  datos: DevolucionDatos,
): Promise<Alquiler> {
  const { data: datosRespuesta } = await api.post<{ data: Alquiler }>(
    `/v1/alquileres/${id}/devoluciones`,
    datos,
  );
  return datosRespuesta.data;
}
