import type { Paginado } from "../types/api";
import type { DatosVincularCliente } from "../types/asistente";
import type {
  Cotizacion,
  AlquilerSolicitud,
  AlquilerSolicitudListaParametros,
  AlquilerSolicitudDatos,
} from "../types/alquileres";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaAlquilerSolicitudes(
  parametros: AlquilerSolicitudListaParametros,
): Promise<Paginado<AlquilerSolicitud>> {
  const { data: respuesta } = await api.get<Paginado<AlquilerSolicitud>>(
    "/v1/solicitudes-alquiler",
    { params: limpiarParametros(parametros) },
  );
  return respuesta;
}

export async function obtenerAlquilerSolicitud(id: number): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.get<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}`,
  );
  return respuesta.data;
}

export async function crearAlquilerSolicitud(
  datos: AlquilerSolicitudDatos,
): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.post<{ data: AlquilerSolicitud }>(
    "/v1/solicitudes-alquiler",
    datos,
  );
  return respuesta.data;
}

export async function actualizarAlquilerSolicitud(
  id: number,
  datos: AlquilerSolicitudDatos,
): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.put<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}`,
    datos,
  );
  return respuesta.data;
}

export async function aprobarAlquilerSolicitud(id: number): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.post<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}/aprobar`,
  );
  return respuesta.data;
}

export async function rechazarAlquilerSolicitud(
  id: number,
  motivo: string,
): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.post<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}/rechazar`,
    { motivo },
  );
  return respuesta.data;
}

export async function cancelarAlquilerSolicitud(
  id: number,
  motivo?: string,
): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.post<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}/cancelar`,
    motivo === undefined ? {} : { motivo },
  );
  return respuesta.data;
}

export async function vincularClienteSolicitud(
  id: number,
  datos: DatosVincularCliente,
): Promise<AlquilerSolicitud> {
  const { data: respuesta } = await api.put<{ data: AlquilerSolicitud }>(
    `/v1/solicitudes-alquiler/${id}/cliente`,
    datos,
  );
  return respuesta.data;
}

export async function obtenerCotizacion(id: number): Promise<Cotizacion> {
  const { data: respuesta } = await api.get<{ data: Cotizacion }>(
    `/v1/solicitudes-alquiler/${id}/cotizacion`,
  );
  return respuesta.data;
}

export async function obtenerCotizacionDocumento(id: number): Promise<string> {
  const { data: respuesta } = await api.get<string>(
    `/v1/solicitudes-alquiler/${id}/cotizacion/documento`,
    {
      responseType: "text",
      headers: { Accept: "text/html" },
      transformResponse: (valor: string) => valor,
    },
  );
  return respuesta;
}
