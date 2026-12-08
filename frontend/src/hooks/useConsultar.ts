import { useCallback, useEffect, useState } from "react";
import { obtenerErrorMensaje } from "../utils/errores";

interface ConsultarEstado<T, P> {
  parametros: P;
  version: number;
  datos: T | null;
  error: string | null;
}


export function useConsultar<T, P>(consulta: (parametros: P) => Promise<T>, parametros: P) {
  const [version, establecerVersion] = useState(0);
  const [estadoLocal, establecerEstado] = useState<ConsultarEstado<T, P> | null>(null);

  useEffect(() => {
    let cancelado = false;

    consulta(parametros)
      .then((datos) => {
        if (!cancelado) {
          establecerEstado({ parametros, version, datos, error: null });
        }
      })
      .catch((error: unknown) => {
        if (!cancelado) {
          establecerEstado({
            parametros,
            version,
            datos: null,
            error: obtenerErrorMensaje(error),
          });
        }
      });

    return () => {
      cancelado = true;
    };
  }, [consulta, parametros, version]);

  const recargar = useCallback(() => establecerVersion((actual) => actual + 1), []);

  const actual =
    estadoLocal !== null && estadoLocal.parametros === parametros && estadoLocal.version === version
      ? estadoLocal
      : null;

  return {
    datos: actual?.datos ?? estadoLocal?.datos ?? null,
    error: actual?.error ?? null,
    cargando: actual === null,
    recargar,
  };
}
