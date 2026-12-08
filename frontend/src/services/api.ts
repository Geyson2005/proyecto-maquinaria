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


export async function asegurarCsrfCookie(): Promise<void> {
  await axios.get(`${env.backendUrl}/sanctum/csrf-cookie`, {
    withCredentials: true,
  });
}
