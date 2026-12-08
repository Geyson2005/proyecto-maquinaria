import type { InicioSesionDatos, Usuario } from "../types/autenticacion";
import { api, asegurarCsrfCookie } from "./api";

export async function inicioSesion(datos: InicioSesionDatos): Promise<Usuario> {
  await asegurarCsrfCookie();
  const { data: datosRespuesta } = await api.post<{ data: Usuario }>("/v1/autenticacion/iniciar-sesion", datos);
  return datosRespuesta.data;
}

export async function cerrarSesion(): Promise<void> {
  await api.post("/v1/autenticacion/cerrar-sesion");
}

export async function obtenerUsuarioActual(): Promise<Usuario> {
  const { data: datosRespuesta } = await api.get<{ data: Usuario }>("/v1/autenticacion/yo");
  return datosRespuesta.data;
}
