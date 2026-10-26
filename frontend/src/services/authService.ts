import type { LoginPayload, User } from "../types/auth";
import { api, ensureCsrfCookie } from "./api";

export async function login(payload: LoginPayload): Promise<User> {
  await ensureCsrfCookie();
  const { data } = await api.post<{ data: User }>("/v1/auth/login", payload);
  return data.data;
}

export async function logout(): Promise<void> {
  await api.post("/v1/auth/logout");
}

export async function getMe(): Promise<User> {
  const { data } = await api.get<{ data: User }>("/v1/auth/me");
  return data.data;
}
