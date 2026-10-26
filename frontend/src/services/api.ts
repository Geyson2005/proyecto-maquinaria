import axios from "axios";
import { env } from "../utils/env";

export const api = axios.create({
  baseURL: env.apiUrl,
  withCredentials: true,
  withXSRFToken: true,
  xsrfCookieName: "XSRF-TOKEN",
  xsrfHeaderName: "X-XSRF-TOKEN",
  headers: {
    Accept: "application/json",
    "X-Requested-With": "XMLHttpRequest",
  },
});

/**
 * Solicita la cookie CSRF de Sanctum. Se usará antes del login (Sprint 1).
 */
export async function ensureCsrfCookie(): Promise<void> {
  await axios.get(`${env.backendUrl}/sanctum/csrf-cookie`, {
    withCredentials: true,
  });
}
