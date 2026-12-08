import type { IndisponibleDetalle } from "../types/alquileres";
import { DisponibilidadMotivos } from "./DisponibilidadMotivos";


export function IndisponibleLista({ detalles }: { detalles: IndisponibleDetalle[] }) {
  if (detalles.length === 0) {
    return null;
  }

  return (
    <div className="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
      <p className="mb-1 font-medium">
        Elementos no disponibles en el periodo:
      </p>
      <ul className="space-y-1">
        {detalles.map((detalle, indice) => (
          <li key={`${detalle.equipo_id ?? `c${detalle.categoria_id}`}-${indice}`}>
            <span className="font-medium">
              {detalle.codigo ? `${detalle.codigo} · ${detalle.nombre}` : detalle.nombre}
            </span>
            {detalle.solicitado !== undefined ? (
              <span>{` — solicitados ${detalle.solicitado}, disponibles ${detalle.disponible ?? 0}`}</span>
            ) : (
              <DisponibilidadMotivos motivos={detalle.motivos} />
            )}
          </li>
        ))}
      </ul>
    </div>
  );
}
