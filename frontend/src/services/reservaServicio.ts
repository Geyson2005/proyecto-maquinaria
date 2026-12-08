import type { Paginado } from "../types/api";
import type {
  ParametrosListaCancelaciones,
  Reserva,
  ReservaListaParametros,
  ReservaDatos,
} from "../types/alquileres";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaReservas(
  parametros: ReservaListaParametros,
): Promise<Paginado<Reserva>> {
  const { data: datosRespuesta } = await api.get<Paginado<Reserva>>("/v1/reservas", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerReserva(id: number): Promise<Reserva> {
  const { data: datosRespuesta } = await api.get<{ data: Reserva }>(
    `/v1/reservas/${id}`,
  );
  return datosRespuesta.data;
}

export async function crearReserva(
  datos: ReservaDatos,
): Promise<Reserva> {
  const { data: datosRespuesta } = await api.post<{ data: Reserva }>(
    "/v1/reservas",
    datos,
  );
  return datosRespuesta.data;
}

export async function cancelarReserva(
  id: number,
  motivo: string,
): Promise<Reserva> {
  const { data: datosRespuesta } = await api.post<{ data: Reserva }>(
    `/v1/reservas/${id}/cancelar`,
    { motivo },
  );
  return datosRespuesta.data;
}

export async function listaCancelaciones(
  parametros: ParametrosListaCancelaciones,
): Promise<Paginado<Reserva>> {
  const { data: datosRespuesta } = await api.get<Paginado<Reserva>>(
    "/v1/reservas/cancelaciones",
    {
      params: limpiarParametros(parametros),
    },
  );
  return datosRespuesta;
}
