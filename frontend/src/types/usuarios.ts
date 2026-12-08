import type { ActivoFiltro, ListaParametros } from "./api";
import type { InternoRol, Rol } from "./autenticacion";

export interface UsuarioListaParametros extends ListaParametros {
  rol?: Rol | "";
  esta_activo?: ActivoFiltro;
}

export interface UsuarioFormularioValores {
  nombre: string;
  email: string;
  rol: InternoRol;
  password: string;
}

export interface UsuarioActualizarDatos {
  nombre: string;
  email: string;
  rol: InternoRol;
}

export interface UsuarioCrearDatos extends UsuarioActualizarDatos {
  password: string;
}
