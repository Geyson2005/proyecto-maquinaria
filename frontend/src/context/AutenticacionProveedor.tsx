import { isAxiosError } from "axios";
import {
  useCallback,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import { api } from "../services/api";
import {
  obtenerUsuarioActual,
  inicioSesion as loginRequest,
  cerrarSesion as solicitarCierreSesion,
} from "../services/autenticacionServicio";
import type { AutenticacionEstado, InicioSesionDatos, Usuario } from "../types/autenticacion";
import { AutenticacionContexto, type AutenticacionContextoValor } from "./autenticacionContexto";

interface DatosAutenticacion {
  estado: AutenticacionEstado;
  usuario: Usuario | null;
}

export function AutenticacionProveedor({ children: hijos }: { children: ReactNode }) {
  const [estadoLocal, establecerEstado] = useState<DatosAutenticacion>({
    estado: "cargando",
    usuario: null,
  });

  // Restaura la sesión al cargar la aplicación.
  useEffect(() => {
    let cancelado = false;

    obtenerUsuarioActual()
      .then((usuario) => {
        if (!cancelado) {
          establecerEstado({ estado: "autenticado", usuario });
        }
      })
      .catch(() => {
        if (!cancelado) {
          establecerEstado({ estado: "sin_autenticar", usuario: null });
        }
      });

    return () => {
      cancelado = true;
    };
  }, []);

  // Si la API responde 401 en cualquier petición privada, se cierra la sesión local.
  useEffect(() => {
    const id = api.interceptors.response.use(
      (respuesta) => respuesta,
      (error: unknown) => {
        if (isAxiosError(error) && error.response?.status === 401) {
          const url = error.config?.url ?? "";
          if (!url.includes("/autenticacion/iniciar-sesion") && !url.includes("/autenticacion/yo")) {
            establecerEstado({ estado: "sin_autenticar", usuario: null });
          }
        }
        return Promise.reject(error);
      },
    );

    return () => {
      api.interceptors.response.eject(id);
    };
  }, []);

  const inicioSesion = useCallback(async (datos: InicioSesionDatos) => {
    const usuario = await loginRequest(datos);
    establecerEstado({ estado: "autenticado", usuario });
  }, []);

  const cerrarSesion = useCallback(async () => {
    try {
      await solicitarCierreSesion();
    } finally {
      establecerEstado({ estado: "sin_autenticar", usuario: null });
    }
  }, []);

  const valor = useMemo<AutenticacionContextoValor>(
    () => ({ usuario: estadoLocal.usuario, estado: estadoLocal.estado, inicioSesion, cerrarSesion }),
    [estadoLocal, inicioSesion, cerrarSesion],
  );

  return <AutenticacionContexto.Provider value={valor}>{hijos}</AutenticacionContexto.Provider>;
}
