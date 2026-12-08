import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { EquipoEstadoInsignia } from "../../components/EquipoEstadoInsignia";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useConsultar } from "../../hooks/useConsultar";
import { useLista } from "../../hooks/useLista";
import { listaCategorias } from "../../services/categoriaServicio";
import { listaEquipo } from "../../services/equipoServicio";
import type { CategoriaListaParametros } from "../../types/categorias";
import type {
  EquipoListaParametros,
  EquipoEstado,
} from "../../types/equipo";
import { OPCIONES_ESTADO } from "../../utils/equipoEstado";
import { tieneRol } from "../../utils/permisos";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;
const PARAMETROS_CATEGORIAS: CategoriaListaParametros = { per_page: 100 };

export function EquipoPagina() {
  const { usuario } = useAutenticacion();
  const ubicacion = useLocation();
  const esAdministracion = tieneRol(usuario, "administrador");

  const [busqueda, establecerBusqueda] = useState("");
  const [categoriaId, establecerCategoriaId] = useState("");
  const [estado, establecerEstado] = useState<EquipoEstado | "">("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<EquipoListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      categoria_id: categoriaId,
      estado,
    }),
    [pagina, diferidoBusqueda, categoriaId, estado],
  );

  const { datos, cargando, error } = useLista(listaEquipo, parametros);
  const categorias = useConsultar(listaCategorias, PARAMETROS_CATEGORIAS);
  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Equipos"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Equipos" }]}
        acciones={
          esAdministracion && (
            <Link to="/equipos/nuevo" className={enlaceBotonClase}>
              Nuevo equipo
            </Link>
          )
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-3">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Buscar por código, nombre, marca o modelo"
          aria-label="Buscar equipos"
          className={campoClase(false)}
        />
        <select
          value={categoriaId}
          onChange={(evento) => {
            establecerCategoriaId(evento.target.value);
            establecerPagina(1);
          }}
          aria-label="Filtrar por categoría"
          className={campoClase(false)}
        >
          <option value="">Todas las categorías</option>
          {categorias.datos?.data.map((categoria) => (
            <option key={categoria.id} value={String(categoria.id)}>
              {categoria.nombre}
            </option>
          ))}
        </select>
        <select
          value={estado}
          onChange={(evento) => {
            establecerEstado(evento.target.value as EquipoEstado | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          {OPCIONES_ESTADO.map((opcion) => (
            <option key={opcion.value} value={opcion.value}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Código</th>
                <th className={claseEncabezado}>Nombre</th>
                <th className={claseEncabezado}>Categoría</th>
                <th className={claseEncabezado}>Marca y modelo</th>
                <th className={claseEncabezado}>Ubicación</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={7} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>Cargando equipos...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron equipos.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={`${claseCelda} whitespace-nowrap font-medium`}>
                      {fila.codigo}
                    </td>
                    <td className={claseCelda}>{fila.nombre}</td>
                    <td className={claseCelda}>{fila.categoria?.nombre ?? "—"}</td>
                    <td className={claseCelda}>
                      {fila.marca} {fila.modelo}
                    </td>
                    <td className={claseCelda}>{fila.ubicacion}</td>
                    <td className={claseCelda}>
                      <EquipoEstadoInsignia
                        estado={fila.estado_efectivo}
                        etiqueta={fila.etiqueta_estado_efectivo}
                      />
                    </td>
                    <td className={claseCelda}>
                      <div className="flex gap-2">
                        <Link
                          to={`/equipos/${fila.id}`}
                          className={enlacePequenoClase}
                        >
                          Ver
                        </Link>
                        {esAdministracion && (
                          <Link
                            to={`/equipos/${fila.id}/editar`}
                            className={enlacePequenoClase}
                          >
                            Editar
                          </Link>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
        {datos && (
          <Paginacion
            meta={datos.meta}
            alPaginaCambiar={establecerPagina}
            disabled={cargando}
          />
        )}
      </div>
    </div>
  );
}
