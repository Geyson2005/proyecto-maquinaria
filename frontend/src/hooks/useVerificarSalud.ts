import { useCallback, useEffect, useState } from "react";
import { obtenerSalud } from "../services/saludServicio";
import type { SaludRespuesta } from "../types/salud";
import { obtenerErrorMensaje } from "../utils/errores";

export type SaludEstado =
  | { estado: "cargando" }
  | { estado: "ok"; datos: SaludRespuesta }
  | { estado: "error"; message: string };

export function useVerificarSalud() {
  const [estadoLocal, establecerEstado] = useState<SaludEstado>({ estado: "cargando" });
  const [intento, establecerIntento] = useState(0);

  useEffect(() => {
    let cancelado = false;

    obtenerSalud()
      .then((datos) => {
        if (!cancelado) {
          establecerEstado({ estado: "ok", datos });
        }
      })
      .catch((error: unknown) => {
        if (!cancelado) {
          establecerEstado({ estado: "error", message: obtenerErrorMensaje(error) });
        }
      });

    return () => {
      cancelado = true;
    };
  }, [intento]);

  const reintentar = useCallback(() => {
    establecerEstado({ estado: "cargando" });
    establecerIntento((actual) => actual + 1);
  }, []);

  return { estado: estadoLocal, reintentar };
}
