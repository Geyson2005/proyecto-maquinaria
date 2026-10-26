import type { Paginated } from "../types/api";
import type { AuditListParams, AuditLog } from "../types/audit";
import { cleanParams } from "../utils/http";
import { api } from "./api";

export async function listAuditLogs(
  params: AuditListParams,
): Promise<Paginated<AuditLog>> {
  const { data } = await api.get<Paginated<AuditLog>>("/v1/audit-logs", {
    params: cleanParams(params),
  });
  return data;
}
