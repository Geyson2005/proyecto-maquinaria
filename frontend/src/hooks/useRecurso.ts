import { useEffect, useState } from "react";
import { obtenerErrorMensaje } from "../utils/errores";

interface RecursoEstado<T> {
  id: number;
  datos: T | null;
  error: string | null;
}

interface RecursoResultado<T> {
  datos: T | null;
  error: string | null;
  cargando: boolean;
}


export function useRecurso<T>(
  consulta: (id: number) => Promise<T>,
  id: number,
): RecursoResultado<T> {
  const [estadoLocal, establecerEstado] = useState<RecursoEstado<T> | null>(null);
  const validoId = Number.isInteger(id);

  useEffect(() => {
    if (!validoId) {
      return;
    }

    let cancelado = false;

    consulta(id)
      .then((datos) => {
        if (!cancelado) {
          establecerEstado({ id, datos, error: null });
        }
      })
      .catch((error: unknown) => {
        if (!cancelado) {
          establecerEstado({ id, datos: null, error: obtenerErrorMensaje(error) });
        }
      });

    return () => {
      cancelado = true;
    };
  }, [consulta, id, validoId]);

  if (!validoId) {
    return { datos: null, error: "Identificador no válido.", cargando: false };
  }

  const actual = estadoLocal !== null && estadoLocal.id === id ? estadoLocal : null;

  return {
    datos: actual?.datos ?? null,
    error: actual?.error ?? null,
    cargando: actual === null,
  };
}
