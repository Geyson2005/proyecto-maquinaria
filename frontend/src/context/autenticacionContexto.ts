import { createContext } from "react";
import type { AutenticacionEstado, InicioSesionDatos, Usuario } from "../types/autenticacion";

export interface AutenticacionContextoValor {
  usuario: Usuario | null;
  estado: AutenticacionEstado;
  inicioSesion: (datos: InicioSesionDatos) => Promise<void>;
  cerrarSesion: () => Promise<void>;
}

export const AutenticacionContexto = createContext<AutenticacionContextoValor | null>(null);
