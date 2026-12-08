import type { BloqueCalendario, TipoBloqueCalendario } from "../types/equipo";
import { diasEnMes, diaSemanaDePrimeroDia } from "./fechas";

export interface CalendarioCelda {
  fecha: string;
  dia: number;
  tipo: TipoBloqueCalendario | null;
  etiqueta: string | null;
}

export type CalendarioSemana = (CalendarioCelda | null)[];


export function construirCalendario(
  mes: string,
  bloqueos: BloqueCalendario[],
): CalendarioSemana[] {
  const celdas: (CalendarioCelda | null)[] = Array.from(
    { length: diaSemanaDePrimeroDia(mes) },
    () => null,
  );

  for (let dia = 1; dia <= diasEnMes(mes); dia++) {
    const fecha = `${mes}-${String(dia).padStart(2, "0")}`;
    const bloqueo = bloqueos.find((detalle) => detalle.inicio <= fecha && fecha <= detalle.fin);

    celdas.push({
      fecha,
      dia,
      tipo: bloqueo?.tipo ?? null,
      etiqueta: bloqueo?.etiqueta ?? null,
    });
  }

  while (celdas.length % 7 !== 0) {
    celdas.push(null);
  }

  const semanas: CalendarioSemana[] = [];

  for (let indice = 0; indice < celdas.length; indice += 7) {
    semanas.push(celdas.slice(indice, indice + 7));
  }

  return semanas;
}
