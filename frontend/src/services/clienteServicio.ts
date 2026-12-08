import type { Paginado } from "../types/api";
import type {
  Cliente,
  ClienteListaParametros,
  ClienteDatos,
  AlquilerListaParametros,
  AlquilerResumen,
} from "../types/clientes";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaClientes(
  parametros: ClienteListaParametros,
): Promise<Paginado<Cliente>> {
  const { data: datosRespuesta } = await api.get<Paginado<Cliente>>("/v1/clientes", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerCliente(id: number): Promise<Cliente> {
  const { data: datosRespuesta } = await api.get<{ data: Cliente }>(`/v1/clientes/${id}`);
  return datosRespuesta.data;
}

export async function crearCliente(
  datos: ClienteDatos,
): Promise<Cliente> {
  const { data: datosRespuesta } = await api.post<{ data: Cliente }>("/v1/clientes", datos);
  return datosRespuesta.data;
}

export async function actualizarCliente(
  id: number,
  datos: ClienteDatos,
): Promise<Cliente> {
  const { data: datosRespuesta } = await api.put<{ data: Cliente }>(
    `/v1/clientes/${id}`,
    datos,
  );
  return datosRespuesta.data;
}

export async function establecerClienteActivo(
  id: number,
  activo: boolean,
): Promise<Cliente> {
  const accion = activo ? "activar" : "desactivar";
  const { data: datosRespuesta } = await api.patch<{ data: Cliente }>(
    `/v1/clientes/${id}/${accion}`,
  );
  return datosRespuesta.data;
}

export async function listaClienteAlquileres(
  parametros: AlquilerListaParametros,
): Promise<Paginado<AlquilerResumen>> {
  const { clienteId, ...parametrosConsulta } = parametros;
  const { data: datosRespuesta } = await api.get<Paginado<AlquilerResumen>>(
    `/v1/clientes/${clienteId}/alquileres`,
    {
      params: limpiarParametros(parametrosConsulta),
    },
  );
  return datosRespuesta;
}
