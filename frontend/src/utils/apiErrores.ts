import { isAxiosError } from "axios";
import type { Compromiso } from "../types/equipo";
import type {
  DetalleNoEntregable,
  ReferenciaIncidenciaAbierta,
} from "../types/alquilerOperaciones";
import type { IndisponibleDetalle } from "../types/alquileres";


export function obtenerErrorCodigo(error: unknown): string | null {
  if (isAxiosError<{ codigo?: string }>(error)) {
    return error.response?.data?.codigo ?? null;
  }

  return null;
}


export function obtenerCompromisos(error: unknown): Compromiso[] {
  if (isAxiosError<{ compromisos?: Compromiso[] }>(error)) {
    const lista = error.response?.data?.compromisos;

    return Array.isArray(lista) ? lista : [];
  }

  return [];
}


export function obtenerIndisponible(error: unknown): IndisponibleDetalle[] {
  if (isAxiosError<{ indisponible?: IndisponibleDetalle[] }>(error)) {
    const lista = error.response?.data?.indisponible;

    return Array.isArray(lista) ? lista : [];
  }

  return [];
}


export function obtenerAbiertoIncidencias(error: unknown): ReferenciaIncidenciaAbierta[] {
  if (isAxiosError<{ incidencias?: ReferenciaIncidenciaAbierta[] }>(error)) {
    const lista = error.response?.data?.incidencias;

    return Array.isArray(lista) ? lista : [];
  }

  return [];
}


export function obtenerNoEntregable(error: unknown): DetalleNoEntregable[] {
  if (isAxiosError<{ equipos?: DetalleNoEntregable[] }>(error)) {
    const lista = error.response?.data?.equipos;

    return Array.isArray(lista) ? lista : [];
  }

  return [];
}
