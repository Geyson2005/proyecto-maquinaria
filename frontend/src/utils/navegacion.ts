import type { Rol } from "../types/autenticacion";
import { SOLO_ADMINISTRADOR, ROLES_CLIENTES, ROLES_INTERNOS } from "./permisos";
import { ROLES_ALQUILERES } from "./alquilerRoles";

export interface ElementoNavegacion {
  etiqueta: string;
  to: string;
  roles: Rol[];
  descripcion: string;
  fin?: boolean;
}

export const ELEMENTOS_NAVEGACION: ElementoNavegacion[] = [
  {
    etiqueta: "Inicio",
    to: "/",
    roles: ROLES_INTERNOS,
    descripcion: "Resumen general",
    fin: true,
  },
  {
    etiqueta: "Clientes",
    to: "/clientes",
    roles: ROLES_CLIENTES,
    descripcion: "Registro y consulta de clientes",
  },
  {
    etiqueta: "Categorías",
    to: "/categorias",
    roles: ROLES_INTERNOS,
    descripcion: "Categorías de equipos",
  },
  {
    etiqueta: "Equipos",
    to: "/equipos",
    roles: ROLES_INTERNOS,
    descripcion: "Inventario de maquinaria",
  },
  {
    etiqueta: "Disponibilidad",
    to: "/disponibilidad",
    roles: ROLES_INTERNOS,
    descripcion: "Consulta por rango de fechas",
  },
  {
    etiqueta: "Solicitudes",
    to: "/solicitudes-alquiler",
    roles: ROLES_ALQUILERES,
    descripcion: "Solicitudes de alquiler",
  },
  {
    etiqueta: "Reservas",
    to: "/reservas",
    roles: ROLES_ALQUILERES,
    descripcion: "Reservas y cancelaciones",
  },
  {
    etiqueta: "Alquileres",
    to: "/alquileres",
    roles: ROLES_ALQUILERES,
    descripcion: "Seguimiento, entregas y devoluciones",
  },
  {
    etiqueta: "Pagos",
    to: "/pagos",
    roles: ROLES_ALQUILERES,
    descripcion: "Pagos registrados y su estado",
  },
  {
    etiqueta: "Incidencias",
    to: "/incidencias",
    roles: ROLES_INTERNOS,
    descripcion: "Daños, faltantes y fallas de equipos",
  },
  {
    etiqueta: "Mantenimientos",
    to: "/mantenimientos",
    roles: ROLES_INTERNOS,
    descripcion: "Mantenimientos preventivos y correctivos",
  },
  {
    etiqueta: "Usuarios",
    to: "/usuarios",
    roles: SOLO_ADMINISTRADOR,
    descripcion: "Usuarios y roles del sistema",
  },
  {
    etiqueta: "Auditoría",
    to: "/auditoria",
    roles: SOLO_ADMINISTRADOR,
    descripcion: "Bitácora de operaciones",
  },
];

export const SECCIONES_ANTERIORES: Record<string, string> = {
  "login": "iniciar-sesion",
  "users": "usuarios",
  "audit-logs": "auditoria",
  "equipment": "equipos",
  "customers": "clientes",
  "rental-requests": "solicitudes-alquiler",
  "reservations": "reservas",
  "rentals": "alquileres",
  "categories": "categorias",
  "availability": "disponibilidad",
  "incidents": "incidencias",
  "payments": "pagos",
  "maintenances": "mantenimientos"
};
