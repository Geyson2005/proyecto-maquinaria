export type Rol =
  | "administrador"
  | "encargado_alquileres"
  | "tecnico_mantenimiento"
  | "asistente";


export type InternoRol = Exclude<Rol, "asistente">;

export interface Usuario {
  id: number;
  nombre: string;
  email: string;
  rol: Rol;
  etiqueta_rol: string;
  esta_activo: boolean;
  ultimo_acceso_en: string | null;
  created_at: string;
  updated_at: string;
}

export type AutenticacionEstado = "cargando" | "autenticado" | "sin_autenticar";

export interface InicioSesionDatos {
  email: string;
  password: string;
}
