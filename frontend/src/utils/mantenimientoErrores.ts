import { isAxiosError } from "axios";
import type { ConflictoMantenimiento } from "../types/mantenimiento";

export function obtenerConflictos(error: unknown): ConflictoMantenimiento[] {
  if (isAxiosError<{ conflictos?: ConflictoMantenimiento[] }>(error)) {
    const lista = error.response?.data?.conflictos;

    return Array.isArray(lista) ? lista : [];
  }

  return [];
}
