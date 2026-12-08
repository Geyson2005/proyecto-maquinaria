import type { Paginado } from "../types/api";
import type { AuditoriaListaParametros, AuditoriaRegistro } from "../types/auditoria";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function listaAuditoriaRegistros(
  parametros: AuditoriaListaParametros,
): Promise<Paginado<AuditoriaRegistro>> {
  const { data: datosRespuesta } = await api.get<Paginado<AuditoriaRegistro>>("/v1/auditoria", {
    params: limpiarParametros(parametros),
  });
  return datosRespuesta;
}
