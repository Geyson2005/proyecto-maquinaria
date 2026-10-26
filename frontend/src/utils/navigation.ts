import type { Role } from "../types/auth";
import { ADMIN_ONLY, CUSTOMER_ROLES, INTERNAL_ROLES } from "./permissions";

export interface NavItem {
  label: string;
  to: string;
  roles: Role[];
  description: string;
  end?: boolean;
}

export const NAV_ITEMS: NavItem[] = [
  {
    label: "Inicio",
    to: "/",
    roles: INTERNAL_ROLES,
    description: "Resumen general",
    end: true,
  },
  {
    label: "Clientes",
    to: "/customers",
    roles: CUSTOMER_ROLES,
    description: "Registro y consulta de clientes",
  },
  {
    label: "Categorías",
    to: "/categories",
    roles: INTERNAL_ROLES,
    description: "Categorías de equipos",
  },
  {
    label: "Usuarios",
    to: "/users",
    roles: ADMIN_ONLY,
    description: "Usuarios y roles del sistema",
  },
  {
    label: "Auditoría",
    to: "/audit-logs",
    roles: ADMIN_ONLY,
    description: "Bitácora de operaciones",
  },
];
