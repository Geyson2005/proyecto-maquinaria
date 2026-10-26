import type { HealthResponse } from "../types/health";
import { api } from "./api";

export async function getHealth(): Promise<HealthResponse> {
  const { data } = await api.get<HealthResponse>("/health");
  return data;
}
