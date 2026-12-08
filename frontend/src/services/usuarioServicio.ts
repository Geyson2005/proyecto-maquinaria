import type { Paginado } from "../types/api";
import type { Usuario } from "../types/autenticacion";
import type {
  UsuarioCrearDatos,
  UsuarioListaParametros,
  UsuarioActualizarDatos,
} from "../types/usuarios";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaUsuarios(
  parametros: UsuarioListaParametros,
): Promise<Paginado<Usuario>> {
  const { data: datosRespuesta } = await api.get<Paginado<Usuario>>("/v1/usuarios", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}

export async function obtenerUsuario(id: number): Promise<Usuario> {
  const { data: datosRespuesta } = await api.get<{ data: Usuario }>(`/v1/usuarios/${id}`);
  return datosRespuesta.data;
}

export async function crearUsuario(datos: UsuarioCrearDatos): Promise<Usuario> {
  const { data: datosRespuesta } = await api.post<{ data: Usuario }>("/v1/usuarios", datos);
  return datosRespuesta.data;
}

export async function actualizarUsuario(
  id: number,
  datos: UsuarioActualizarDatos,
): Promise<Usuario> {
  const { data: datosRespuesta } = await api.put<{ data: Usuario }>(`/v1/usuarios/${id}`, datos);
  return datosRespuesta.data;
}

export async function establecerUsuarioActivo(
  id: number,
  activo: boolean,
): Promise<Usuario> {
  const accion = activo ? "activar" : "desactivar";
  const { data: datosRespuesta } = await api.patch<{ data: Usuario }>(`/v1/usuarios/${id}/${accion}`);
  return datosRespuesta.data;
}
