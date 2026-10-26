export type Role =
  | "admin"
  | "rental_manager"
  | "maintenance_technician"
  | "assistant";

/** Roles que pueden iniciar sesión en la interfaz (excluye la cuenta técnica del asistente). */
export type InternalRole = Exclude<Role, "assistant">;

export interface User {
  id: number;
  name: string;
  email: string;
  role: Role;
  role_label: string;
  is_active: boolean;
  last_login_at: string | null;
  created_at: string;
  updated_at: string;
}

export type AuthStatus = "loading" | "authenticated" | "unauthenticated";

export interface LoginPayload {
  email: string;
  password: string;
}
