import { useState, type FormEvent } from "react";
import { DisponibilidadMotivos } from "../../components/DisponibilidadMotivos";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { EstadoInsignia } from "../../components/EstadoInsignia";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useConsultar } from "../../hooks/useConsultar";
import { useLista } from "../../hooks/useLista";
import { listaDisponibilidad } from "../../services/disponibilidadServicio";
import { listaCategorias } from "../../services/categoriaServicio";
import type { CategoriaListaParametros } from "../../types/categorias";
import type {
  DisponibilidadFiltro,
  DisponibilidadParametros,
} from "../../types/equipo";
import { agregarDias, hoyISO } from "../../utils/fechas";
import { validarFechaRango } from "../../utils/equipoValidadores";
import {
  tarjetaClase,
  campoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";

const POR_PAGINA = 15;
const PARAMETROS_CATEGORIAS: CategoriaListaParametros = { per_page: 100 };

function DisponibilidadResultados({
  query: parametrosConsulta,
  alPaginaCambiar,
}: {
  query: DisponibilidadParametros;
  alPaginaCambiar: (pagina: number) => void;
}) {
  const {
    datos,
    cargando,
    error,
  } = useLista(listaDisponibilidad, parametrosConsulta);
  const filas = datos?.data ?? [];

  return (
    <div className={`${tarjetaClase} mt-4`}>
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={claseEncabezado}>Equipo</th>
              <th className={claseEncabezado}>Categoría</th>
              <th className={claseEncabezado}>Disponibilidad</th>
              <th className={claseEncabezado}>Detalle</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {error && (
              <TablaMensaje colSpan={4} tono="error">
                {error}
              </TablaMensaje>
            )}
            {!error && cargando && filas.length === 0 && (
              <TablaMensaje colSpan={4}>
                Consultando disponibilidad...
              </TablaMensaje>
            )}
            {!error && !cargando && filas.length === 0 && (
              <TablaMensaje colSpan={4}>
                No se encontraron equipos para los criterios indicados.
              </TablaMensaje>
            )}
            {!error &&
              filas.map((fila) => (
                <tr key={fila.equipos.id}>
                  <td className={claseCelda}>
                    <span className="font-medium">{fila.equipos.codigo}</span>{" "}
                    {fila.equipos.nombre}
                  </td>
                  <td className={claseCelda}>
                    {fila.equipos.categoria?.nombre ?? "—"}
                  </td>
                  <td className={claseCelda}>
                    <EstadoInsignia
                      variante={fila.disponible ? "exito" : "error"}
                    >
                      {fila.disponible ? "Disponible" : "No disponible"}
                    </EstadoInsignia>
                  </td>
                  <td className={claseCelda}>
                    <DisponibilidadMotivos motivos={fila.motivos} />
                  </td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>
      {datos && (
        <Paginacion
          meta={datos.meta}
          alPaginaCambiar={alPaginaCambiar}
          disabled={cargando}
        />
      )}
    </div>
  );
}

export function DisponibilidadPagina() {
  const [inicio, establecerInicio] = useState(() => hoyISO());
  const [fin, establecerFin] = useState(() => agregarDias(hoyISO(), 6));
  const [categoriaId, establecerCategoriaId] = useState("");
  const [disponibilidad, establecerDisponibilidad] =
    useState<DisponibilidadFiltro>("");
  const [busqueda, establecerBusqueda] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [parametrosConsulta, establecerQuery] = useState<DisponibilidadParametros | null>(
    null,
  );
  const categorias = useConsultar(listaCategorias, PARAMETROS_CATEGORIAS);

  function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();

    const validacion = validarFechaRango(inicio, fin);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerQuery({
      inicio,
      fin,
      categoria_id: categoriaId,
      disponibilidad,
      busqueda: busqueda.trim(),
      page: 1,
      per_page: POR_PAGINA,
    });
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Disponibilidad"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Disponibilidad" },
        ]}
      />

      <form
        onSubmit={manejarEnviar}
        noValidate
        className={`${tarjetaClase} grid items-start gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3`}
      >
        <FormularioCampo
          etiqueta="Fecha inicial"
          htmlFor="inicio"
          error={errores.inicio}
          required
        >
          <input
            id="inicio"
            type="date"
            value={inicio}
            onChange={(evento) => establecerInicio(evento.target.value)}
            className={campoClase(Boolean(errores.inicio))}
            aria-invalid={Boolean(errores.inicio)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Fecha final"
          htmlFor="fin"
          error={errores.fin}
          required
        >
          <input
            id="fin"
            type="date"
            value={fin}
            onChange={(evento) => establecerFin(evento.target.value)}
            className={campoClase(Boolean(errores.fin))}
            aria-invalid={Boolean(errores.fin)}
          />
        </FormularioCampo>

        <FormularioCampo etiqueta="Categoría" htmlFor="availability-category">
          <select
            id="availability-category"
            value={categoriaId}
            onChange={(evento) => establecerCategoriaId(evento.target.value)}
            className={campoClase(false)}
          >
            <option value="">Todas las categorías</option>
            {categorias.datos?.data.map((categoria) => (
              <option key={categoria.id} value={String(categoria.id)}>
                {categoria.nombre}
              </option>
            ))}
          </select>
        </FormularioCampo>

        <FormularioCampo etiqueta="Mostrar" htmlFor="availability-filter">
          <select
            id="availability-filter"
            value={disponibilidad}
            onChange={(evento) =>
              establecerDisponibilidad(
                evento.target.value as DisponibilidadFiltro,
              )
            }
            className={campoClase(false)}
          >
            <option value="">Todos</option>
            <option value="available">Solo disponibles</option>
            <option value="unavailable">Solo no disponibles</option>
          </select>
        </FormularioCampo>

        <FormularioCampo etiqueta="Buscar equipo" htmlFor="availability-search">
          <input
            id="availability-search"
            value={busqueda}
            onChange={(evento) => establecerBusqueda(evento.target.value)}
            placeholder="Código, nombre, marca o modelo"
            className={campoClase(false)}
          />
        </FormularioCampo>

        <div className="flex items-end sm:pt-6">
          <Boton type="submit">Consultar</Boton>
        </div>
      </form>

      {parametrosConsulta && (
        <DisponibilidadResultados
          query={parametrosConsulta}
          alPaginaCambiar={(pagina) =>
            establecerQuery((actual) =>
              actual ? { ...actual, page: pagina } : actual,
            )
          }
        />
      )}
    </div>
  );
}
