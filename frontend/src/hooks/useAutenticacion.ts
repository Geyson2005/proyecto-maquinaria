import { useContext } from "react";
import { AutenticacionContexto, type AutenticacionContextoValor } from "../context/autenticacionContexto";

export function useAutenticacion(): AutenticacionContextoValor {
  const contexto = useContext(AutenticacionContexto);

  if (contexto === null) {
    throw new Error("useAuth debe usarse dentro de AuthProvider");
  }

  return contexto;
}
