import { useMemo } from "react";
import { useConsultar } from "../hooks/useConsultar";
import { listaDisponibilidad } from "../services/disponibilidadServicio";
import type { DisponibilidadParametros } from "../types/equipo";
import { Alerta } from "./Alerta";

interface PropiedadesEquipoSelector {
  inicio: string;
  fin: string;

  categoriaId?: number;
  seleccionado: number[];
  alCambiar: (ids: number[]) => void;

  max?: number;
}


export function EquipoSelector({
  inicio,
  fin,
  categoriaId,
  seleccionado,
  alCambiar,
  max: maximo,
}: PropiedadesEquipoSelector) {
  const parametros = useMemo<DisponibilidadParametros>(
    () => ({
      inicio,
      fin,
      categoria_id: categoriaId === undefined ? "" : String(categoriaId),
      disponibilidad: "disponible",
      page: 1,
      per_page: 100,
    }),
    [inicio, fin, categoriaId],
  );

  const { datos, cargando, error } = useConsultar(listaDisponibilidad, parametros);
  const filas = datos?.data ?? [];
  const limiteAlcanzado = maximo !== undefined && seleccionado.length >= maximo;

  function alternar(id: number) {
    alCambiar(
      seleccionado.includes(id)
        ? seleccionado.filter((actual) => actual !== id)
        : [...seleccionado, id],
    );
  }

  if (error) {
    return <Alerta variante="error">{error}</Alerta>;
  }

  if (cargando && datos === null) {
    return (
      <p className="text-sm text-slate-500">Buscando equipos disponibles...</p>
    );
  }

  if (filas.length === 0) {
    return (
      <p className="text-sm text-slate-600">
        No hay equipos disponibles en el periodo.
      </p>
    );
  }

  return (
    <div>
      <ul className="max-h-60 space-y-1 overflow-y-auto rounded border border-slate-200 p-2">
        {filas.map((fila) => {
          const marcado = seleccionado.includes(fila.equipos.id);

          return (
            <li key={fila.equipos.id}>
              <label className="flex items-center gap-2 text-sm text-slate-800">
                <input
                  type="checkbox"
                  checked={marcado}
                  disabled={!marcado && limiteAlcanzado}
                  onChange={() => alternar(fila.equipos.id)}
                />
                {`${fila.equipos.codigo} · ${fila.equipos.nombre}`}
              </label>
            </li>
          );
        })}
      </ul>
      <p className="mt-1 text-xs text-slate-500">
        Seleccionados: {seleccionado.length}
        {maximo !== undefined ? ` de ${maximo}` : ""}
      </p>
    </div>
  );
}
