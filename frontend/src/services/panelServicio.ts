import type { Panel, ParametrosPanel } from "../types/panel";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

export async function obtenerPanel(
  params: ParametrosPanel = {},
): Promise<Panel> {
  const { data } = await api.get<{ data: Panel }>("/v1/panel", {
    params: limpiarParametros(params),
  });
  return data.data;
}
