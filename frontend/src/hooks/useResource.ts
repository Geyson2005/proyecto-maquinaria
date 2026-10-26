import { useEffect, useState } from "react";
import { getErrorMessage } from "../utils/errors";

interface ResourceState<T> {
  id: number;
  data: T | null;
  error: string | null;
}

/**
 * Carga un recurso por id. `fetcher` debe ser una función estable (de módulo).
 */
export function useResource<T>(
  fetcher: (id: number) => Promise<T>,
  id: number,
) {
  const [state, setState] = useState<ResourceState<T> | null>(null);

  useEffect(() => {
    let cancelled = false;

    fetcher(id)
      .then((data) => {
        if (!cancelled) {
          setState({ id, data, error: null });
        }
      })
      .catch((error: unknown) => {
        if (!cancelled) {
          setState({ id, data: null, error: getErrorMessage(error) });
        }
      });

    return () => {
      cancelled = true;
    };
  }, [fetcher, id]);

  const current = state !== null && state.id === id ? state : null;

  return {
    data: current?.data ?? null,
    error: current?.error ?? null,
    loading: current === null,
  };
}
