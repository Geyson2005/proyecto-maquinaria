import { Navigate, useLocation } from "react-router";
import { SECCIONES_ANTERIORES } from "../utils/navegacion";

export function RedireccionRutaAnterior() {
  const ubicacion = useLocation();
  const segmentos = ubicacion.pathname.split("/");
  segmentos[1] = SECCIONES_ANTERIORES[segmentos[1]] ?? segmentos[1];
  if (segmentos[2] === "new") segmentos[2] = "nuevo";
  if (segmentos[2] === "cancellations") segmentos[2] = "cancelaciones";
  if (segmentos[3] === "edit") segmentos[3] = "editar";

  const parametros = new URLSearchParams(ubicacion.search);
  const equivalencias: Record<string, string> = segmentos[1] === "reservas"
    ? { request: "solicitud" }
    : segmentos[1] === "alquileres"
      ? { reservation: "reserva" }
      : segmentos[1] === "incidencias"
        ? { equipment: "equipo", equipos: "equipo" }
        : {};
  for (const [anterior, actual] of Object.entries(equivalencias)) {
    const valor = parametros.get(anterior);
    if (valor !== null) {
      if (!parametros.has(actual)) parametros.set(actual, valor);
      parametros.delete(anterior);
    }
  }

  return (
    <Navigate
      replace
      state={ubicacion.state}
      to={{ pathname: segmentos.join("/"), search: parametros.toString(), hash: ubicacion.hash }}
    />
  );
}
