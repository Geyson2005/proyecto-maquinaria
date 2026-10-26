import type { ActiveFilter, ListParams } from "./api";
import type { InternalRole, Role } from "./auth";

export interface UserListParams extends ListParams {
  role?: Role | "";
  is_active?: ActiveFilter;
}

export interface UserFormValues {
  name: string;
  email: string;
  role: InternalRole;
  password: string;
}

export interface UserUpdatePayload {
  name: string;
  email: string;
  role: InternalRole;
}

export interface UserCreatePayload extends UserUpdatePayload {
  password: string;
}
