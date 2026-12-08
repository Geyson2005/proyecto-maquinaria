import type { SaludRespuesta } from "../types/salud";
import { api } from "./api";

export async function obtenerSalud(): Promise<SaludRespuesta> {
  const { data: datosRespuesta } = await api.get<SaludRespuesta>("/salud");
  return datosRespuesta;
}
