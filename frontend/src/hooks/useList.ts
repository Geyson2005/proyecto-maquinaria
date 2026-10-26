import { useCallback, useEffect, useState } from "react";
import type { Paginated } from "../types/api";
import { getErrorMessage } from "../utils/errors";

interface ListState<T, P> {
  params: P;
  version: number;
  data: Paginated<T> | null;
  error: string | null;
}

/**
 * Carga un listado paginado. `fetcher` debe ser una función estable (de módulo)
 * y `params` debe memorizarse con useMemo en el componente.
 */
export function useList<T, P>(
  fetcher: (params: P) => Promise<Paginated<T>>,
  params: P,
) {
  const [version, setVersion] = useState(0);
  const [state, setState] = useState<ListState<T, P> | null>(null);

  useEffect(() => {
    let cancelled = false;

    fetcher(params)
      .then((data) => {
        if (!cancelled) {
          setState({ params, version, data, error: null });
        }
      })
      .catch((error: unknown) => {
        if (!cancelled) {
          setState({
            params,
            version,
            data: null,
            error: getErrorMessage(error),
          });
        }
      });

    return () => {
      cancelled = true;
    };
  }, [fetcher, params, version]);

  const reload = useCallback(() => setVersion((current) => current + 1), []);

  const current =
    state !== null && state.params === params && state.version === version
      ? state
      : null;

  return {
    data: current?.data ?? state?.data ?? null,
    error: current?.error ?? null,
    loading: current === null,
    reload,
  };
}
