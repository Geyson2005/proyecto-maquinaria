import { useEffect, useState } from "react";

export function useValorDiferido<T>(valor: T, espera = 350): T {
  const [diferido, establecerDiferido] = useState(valor);

  useEffect(() => {
    const temporizador = setTimeout(() => establecerDiferido(valor), espera);

    return () => clearTimeout(temporizador);
  }, [valor, espera]);

  return diferido;
}
