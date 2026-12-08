import type { DisponibilidadMotivo } from "../types/equipo";
import { formatoPeriodo } from "../utils/fechas";

interface PropiedadesDisponibilidadMotivos {
  motivos: DisponibilidadMotivo[];
}


export function DisponibilidadMotivos({ motivos }: PropiedadesDisponibilidadMotivos) {
  if (motivos.length === 0) {
    return (
      <span className="text-sm text-slate-600">
        Disponible para todo el periodo.
      </span>
    );
  }

  return (
    <ul className="space-y-0.5 text-sm text-slate-700">
      {motivos.map((motivo, indice) => (
        <li key={`${motivo.codigo}-${indice}`}>
          {motivo.desde
            ? `${motivo.etiqueta}: ${formatoPeriodo(motivo.desde, motivo.hasta)}`
            : motivo.etiqueta}
        </li>
      ))}
    </ul>
  );
}
