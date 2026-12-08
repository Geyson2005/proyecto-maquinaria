import { isAxiosError } from "axios";
import type { CuerpoErrorApi } from "../types/api";

export function obtenerErrorMensaje(error: unknown): string {
  if (isAxiosError<CuerpoErrorApi>(error)) {
    if (error.response) {
      const mensaje = error.response.data?.message;
      if (typeof mensaje === "string" && mensaje !== "") {
        return mensaje;
      }
      return `La API respondió con HTTP ${error.response.status}`;
    }
    return "No se pudo conectar con la API. Verifica que Laravel esté en ejecución y que CORS esté configurado.";
  }

  if (error instanceof Error) {
    return error.message;
  }

  return "Error desconocido";
}


export function obtenerCampoErrores(error: unknown): Record<string, string> {
  if (!isAxiosError<CuerpoErrorApi>(error) || error.response?.status !== 422) {
    return {};
  }

  const sinProcesar = error.response.data?.errors;
  if (!sinProcesar) {
    return {};
  }

  const resultado: Record<string, string> = {};
  for (const [campo, mensajes] of Object.entries(sinProcesar)) {
    const primero = mensajes[0];
    if (primero) {
      resultado[campo] = primero;
    }
  }

  return resultado;
}
