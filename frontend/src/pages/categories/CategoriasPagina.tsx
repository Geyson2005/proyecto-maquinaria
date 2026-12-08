import { useMemo, useState } from "react";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { ConfirmacionDialogo } from "../../components/ConfirmacionDialogo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { EstadoInsignia } from "../../components/EstadoInsignia";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import {
  eliminarCategoria,
  listaCategorias,
  establecerCategoriaActivo,
} from "../../services/categoriaServicio";
import type { ActivoFiltro } from "../../types/api";
import type { Categoria, CategoriaListaParametros } from "../../types/categorias";
import { obtenerErrorMensaje } from "../../utils/errores";
import { tieneRol } from "../../utils/permisos";
import { tarjetaClase, campoClase, claseCelda, claseEncabezado } from "../../utils/estilos";
import { CategoriaFormularioModal } from "./CategoriaFormularioModal";

const POR_PAGINA = 15;

interface Aviso {
  tipo: "exito" | "error";
  texto: string;
}

interface FormularioDestino {
  categoria: Categoria | null;
}

export function CategoriasPagina() {
  const { usuario } = useAutenticacion();
  const esAdministracion = tieneRol(usuario, "administrador");

  const [busqueda, establecerBusqueda] = useState("");
  const [activo, establecerActivo] = useState<ActivoFiltro>("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<Aviso | null>(null);
  const [formularioDestino, establecerFormularioDestino] = useState<FormularioDestino | null>(null);
  const [aEliminar, establecerAEliminar] = useState<Categoria | null>(null);
  const [ocupado, establecerOcupado] = useState(false);

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<CategoriaListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      esta_activo: activo,
    }),
    [pagina, diferidoBusqueda, activo],
  );

  const { datos, cargando, error, recargar } = useLista(listaCategorias, parametros);

  async function cambiarEstado(categoria: Categoria, activar: boolean) {
    establecerOcupado(true);
    try {
      await establecerCategoriaActivo(categoria.id, activar);
      establecerAviso({
        tipo: "exito",
        texto: activar
          ? `Categoría ${categoria.nombre} activada.`
          : `Categoría ${categoria.nombre} desactivada.`,
      });
      recargar();
    } catch (errorCapturado) {
      establecerAviso({ tipo: "error", texto: obtenerErrorMensaje(errorCapturado) });
    } finally {
      establecerOcupado(false);
    }
  }

  async function confirmacionEliminar(categoria: Categoria) {
    establecerOcupado(true);
    try {
      await eliminarCategoria(categoria.id);
      establecerAviso({
        tipo: "exito",
        texto: `Categoría ${categoria.nombre} eliminada.`,
      });
      recargar();
    } catch (errorCapturado) {
      establecerAviso({ tipo: "error", texto: obtenerErrorMensaje(errorCapturado) });
    } finally {
      establecerOcupado(false);
      establecerAEliminar(null);
    }
  }

  const filas = datos?.data ?? [];
  const columnas = esAdministracion ? 5 : 4;

  return (
    <div>
      <PaginaEncabezado
        titulo="Categorías de equipos"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Categorías" }]}
        acciones={
          esAdministracion && (
            <Boton onClick={() => establecerFormularioDestino({ categoria: null })}>
              Nueva categoría
            </Boton>
          )
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante={aviso.tipo} alCerrar={() => establecerAviso(null)}>
            {aviso.texto}
          </Alerta>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-2">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Buscar por nombre"
          aria-label="Buscar categorías"
          className={campoClase(false)}
        />
        <select
          value={activo}
          onChange={(evento) => {
            establecerActivo(evento.target.value as ActivoFiltro);
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          <option value="1">Activas</option>
          <option value="0">Inactivas</option>
        </select>
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Nombre</th>
                <th className={claseEncabezado}>Descripción</th>
                <th className={claseEncabezado}>Equipos</th>
                <th className={claseEncabezado}>Estado</th>
                {esAdministracion && <th className={claseEncabezado}>Acciones</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={columnas} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={columnas}>
                  Cargando categorías...
                </TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={columnas}>
                  No se encontraron categorías.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={claseCelda}>{fila.nombre}</td>
                    <td className={claseCelda}>{fila.descripcion ?? "—"}</td>
                    <td className={claseCelda}>
                      {fila.cantidad_equipos === 0
                        ? "Sin equipos asociados"
                        : fila.cantidad_equipos}
                    </td>
                    <td className={claseCelda}>
                      <EstadoInsignia
                        variante={fila.esta_activo ? "exito" : "error"}
                      >
                        {fila.esta_activo ? "Activa" : "Inactiva"}
                      </EstadoInsignia>
                    </td>
                    {esAdministracion && (
                      <td className={claseCelda}>
                        <div className="flex gap-2">
                          <Boton
                            tamano="sm"
                            variante="secundario"
                            disabled={ocupado}
                            onClick={() => establecerFormularioDestino({ categoria: fila })}
                          >
                            Editar
                          </Boton>
                          <Boton
                            tamano="sm"
                            variante="secundario"
                            disabled={ocupado}
                            onClick={() => cambiarEstado(fila, !fila.esta_activo)}
                          >
                            {fila.esta_activo ? "Desactivar" : "Activar"}
                          </Boton>
                          <Boton
                            tamano="sm"
                            variante="secundario"
                            disabled={ocupado}
                            onClick={() => establecerAEliminar(fila)}
                          >
                            Eliminar
                          </Boton>
                        </div>
                      </td>
                    )}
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

      {formularioDestino && (
        <CategoriaFormularioModal
          key={formularioDestino.categoria?.id ?? "nuevo"}
          categoria={formularioDestino.categoria}
          onClose={() => establecerFormularioDestino(null)}
          alGuardar={(mensaje) => {
            establecerFormularioDestino(null);
            establecerAviso({ tipo: "exito", texto: mensaje });
            recargar();
          }}
        />
      )}

      {aEliminar && (
        <ConfirmacionDialogo
          titulo="Eliminar categoría"
          mensaje={`Se eliminará la categoría ${aEliminar.nombre}. Si tiene equipos asociados, el sistema no lo permitirá y deberá desactivarla.`}
          confirmacionEtiqueta="Eliminar"
          peligro
          cargando={ocupado}
          alConfirmacion={() => confirmacionEliminar(aEliminar)}
          alCancelar={() => establecerAEliminar(null)}
        />
      )}
    </div>
  );
}
