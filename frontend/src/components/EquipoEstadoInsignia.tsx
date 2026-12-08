import type { EstadoEfectivo } from "../types/equipo";
import { ETIQUETAS_ESTADO, ESTILOS_ESTADO } from "../utils/equipoEstado";

interface PropiedadesEquipoEstadoInsignia {
  estado: EstadoEfectivo;

  etiqueta?: string;
}

export function EquipoEstadoInsignia({
  estado,
  etiqueta,
}: PropiedadesEquipoEstadoInsignia) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${ESTILOS_ESTADO[estado]}`}
    >
      {etiqueta ?? ETIQUETAS_ESTADO[estado]}
    </span>
  );
}
