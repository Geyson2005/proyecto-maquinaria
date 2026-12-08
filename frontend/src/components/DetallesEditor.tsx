import { useConsultar } from "../hooks/useConsultar";
import { listaCategorias } from "../services/categoriaServicio";
import { listaEquipo } from "../services/equipoServicio";
import type { CategoriaListaParametros } from "../types/categorias";
import type { EquipoListaParametros } from "../types/equipo";
import type { DetalleBorrador } from "../types/alquileres";
import { vacioDetalle } from "../utils/alquilerDatos";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Boton } from "./Boton";

const PARAMETROS_EQUIPOS: EquipoListaParametros = {
  page: 1,
  per_page: 100,
  busqueda: "",
  estado: "disponible",
};
const PARAMETROS_CATEGORIAS: CategoriaListaParametros = { esta_activo: "1", per_page: 100 };

interface PropiedadesDetallesEditor {
  detalles: DetalleBorrador[];
  errores: CampoErrores;
  alCambiar: (detalles: DetalleBorrador[]) => void;
}


export function DetallesEditor({ detalles, errores, alCambiar }: PropiedadesDetallesEditor) {
  const equipos = useConsultar(listaEquipo, PARAMETROS_EQUIPOS);
  const categorias = useConsultar(listaCategorias, PARAMETROS_CATEGORIAS);

  function actualizar(clave: string, cambios: Partial<DetalleBorrador>) {
    alCambiar(
      detalles.map((detalle) => (detalle.key === clave ? { ...detalle, ...cambios } : detalle)),
    );
  }

  return (
    <div className="space-y-2">
      {errores.detalles && <p className="text-xs text-red-600">{errores.detalles}</p>}

      {detalles.map((detalle, indice) => {
        const numero = indice + 1;
        const error = errores[`detalle_${indice}`];

        return (
          <div key={detalle.key} className="rounded border border-slate-200 p-2">
            <div className="flex flex-wrap items-center gap-2">
              <span className="w-24 text-xs font-medium text-slate-600">
                {detalle.clase === "equipos" ? "Equipo" : "Categoría"}
              </span>

              {detalle.clase === "equipos" ? (
                <select
                  value={detalle.equipo_id}
                  onChange={(evento) =>
                    actualizar(detalle.key, { equipo_id: evento.target.value })
                  }
                  aria-label={`Equipo del ítem ${numero}`}
                  className={`${campoClase(Boolean(error))} flex-1`}
                >
                  <option value="">Seleccione un equipo</option>
                  {equipos.datos?.data.map((fila) => (
                    <option key={fila.id} value={String(fila.id)}>
                      {`${fila.codigo} · ${fila.nombre}`}
                    </option>
                  ))}
                </select>
              ) : (
                <>
                  <select
                    value={detalle.categoria_id}
                    onChange={(evento) =>
                      actualizar(detalle.key, { categoria_id: evento.target.value })
                    }
                    aria-label={`Categoría del ítem ${numero}`}
                    className={`${campoClase(Boolean(error))} flex-1`}
                  >
                    <option value="">Seleccione una categoría</option>
                    {categorias.datos?.data.map((fila) => (
                      <option key={fila.id} value={String(fila.id)}>
                        {fila.nombre}
                      </option>
                    ))}
                  </select>
                  <input
                    type="number"
                    min={1}
                    max={99}
                    value={detalle.cantidad}
                    onChange={(evento) =>
                      actualizar(detalle.key, { cantidad: evento.target.value })
                    }
                    aria-label={`Cantidad del ítem ${numero}`}
                    className={`${campoClase(false)} w-24`}
                  />
                </>
              )}

              <Boton
                variante="secundario"
                tamano="sm"
                onClick={() =>
                  alCambiar(detalles.filter((actual) => actual.key !== detalle.key))
                }
                aria-label={`Quitar ítem ${numero}`}
              >
                Quitar
              </Boton>
            </div>
            {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
          </div>
        );
      })}

      <div className="flex gap-2">
        <Boton
          variante="secundario"
          tamano="sm"
          onClick={() => alCambiar([...detalles, vacioDetalle("equipos")])}
        >
          Agregar equipo
        </Boton>
        <Boton
          variante="secundario"
          tamano="sm"
          onClick={() => alCambiar([...detalles, vacioDetalle("categoria")])}
        >
          Agregar categoría
        </Boton>
      </div>
    </div>
  );
}
