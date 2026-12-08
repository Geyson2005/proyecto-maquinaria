import type { EquipoArchivo } from "../types/equipo";
import { api } from "./api";

export async function listaEquipoArchivos(
  equipoId: number,
): Promise<EquipoArchivo[]> {
  const { data: datosRespuesta } = await api.get<{ data: EquipoArchivo[] }>(
    `/v1/equipos/${equipoId}/archivos`,
  );
  return datosRespuesta.data;
}

export async function subirEquipoArchivo(
  equipoId: number,
  archivo: File,
): Promise<EquipoArchivo> {
  const formulario = new FormData();
  formulario.append("file", archivo);

  const { data: datosRespuesta } = await api.post<{ data: EquipoArchivo }>(
    `/v1/equipos/${equipoId}/archivos`,
    formulario,
  );
  return datosRespuesta.data;
}


export async function descargarEquipoArchivo(
  archivo: EquipoArchivo,
): Promise<Blob> {
  const { data: datosRespuesta } = await api.get<Blob>(archivo.url_descarga, {
    responseType: "blob",
  });
  return datosRespuesta;
}
