import type { ListParams } from "./api";

export interface AuditLog {
  id: number;
  user: { id: number; name: string } | null;
  action: string;
  entity_type: string;
  entity_id: number | null;
  old_values: Record<string, unknown> | null;
  new_values: Record<string, unknown> | null;
  ip: string | null;
  created_at: string;
}

export interface AuditListParams extends ListParams {
  user_id?: string;
  action?: string;
  entity_type?: string;
  from?: string;
  to?: string;
}
