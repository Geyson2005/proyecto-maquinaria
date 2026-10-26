import type { InternalRole, Role, User } from "../types/auth";

export const ROLE_LABELS: Record<Role, string> = {
  admin: "Administrador",
  rental_manager: "Encargado de alquileres",
  maintenance_technician: "Técnico de mantenimiento",
  assistant: "Asistente (cuenta técnica)",
};

export const ADMIN_ONLY: Role[] = ["admin"];
export const CUSTOMER_ROLES: Role[] = ["admin", "rental_manager"];
export const INTERNAL_ROLES: InternalRole[] = [
  "admin",
  "rental_manager",
  "maintenance_technician",
];

/**
 * Comprobación solo visual. La autorización real la decide siempre el backend.
 */
export function hasRole(user: User | null, ...roles: Role[]): boolean {
  return user !== null && roles.includes(user.role);
}
