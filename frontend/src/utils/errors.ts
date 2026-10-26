import { isAxiosError } from "axios";
import type { ApiErrorBody } from "../types/api";

export function getErrorMessage(error: unknown): string {
  if (isAxiosError<ApiErrorBody>(error)) {
    if (error.response) {
      const message = error.response.data?.message;
      if (typeof message === "string" && message !== "") {
        return message;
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

/**
 * Errores de validación (HTTP 422) por campo: se toma el primer mensaje de cada uno.
 */
export function getFieldErrors(error: unknown): Record<string, string> {
  if (!isAxiosError<ApiErrorBody>(error) || error.response?.status !== 422) {
    return {};
  }

  const raw = error.response.data?.errors;
  if (!raw) {
    return {};
  }

  const result: Record<string, string> = {};
  for (const [field, messages] of Object.entries(raw)) {
    const first = messages[0];
    if (first) {
      result[field] = first;
    }
  }

  return result;
}
