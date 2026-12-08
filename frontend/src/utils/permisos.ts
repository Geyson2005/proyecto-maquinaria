import type { InternoRol, Rol, Usuario } from "../types/autenticacion";

export const ETIQUETAS_ROL: Record<Rol, string> = {
  administrador: "Administrador",
  encargado_alquileres: "Encargado de alquileres",
  tecnico_mantenimiento: "Técnico de mantenimiento",
  asistente: "Asistente (cuenta técnica)",
};

export const SOLO_ADMINISTRADOR: Rol[] = ["administrador"];
export const ROLES_CLIENTES: Rol[] = ["administrador", "encargado_alquileres"];
export const ROLES_INTERNOS: InternoRol[] = [
  "administrador",
  "encargado_alquileres",
  "tecnico_mantenimiento",
];


export function tieneRol(usuario: Usuario | null, ...roles: Rol[]): boolean {
  return usuario !== null && roles.includes(usuario.rol);
}
