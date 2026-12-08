import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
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
import { listaUsuarios, establecerUsuarioActivo } from "../../services/usuarioServicio";
import type { ActivoFiltro } from "../../types/api";
import type { Rol, Usuario } from "../../types/autenticacion";
import type { UsuarioListaParametros } from "../../types/usuarios";
import { obtenerErrorMensaje } from "../../utils/errores";
import { formatoFechaHora } from "../../utils/formato";
import { ROLES_INTERNOS, ETIQUETAS_ROL } from "../../utils/permisos";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

interface Aviso {
  tipo: "exito" | "error";
  texto: string;
}

export function UsuariosPagina() {
  const { usuario: actual } = useAutenticacion();
  const ubicacion = useLocation();
  const [busqueda, establecerBusqueda] = useState("");
  const [rol, establecerRol] = useState<Rol | "">("");
  const [activo, establecerActivo] = useState<ActivoFiltro>("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<Aviso | null>(() => {
    const texto = (ubicacion.state as { aviso?: string } | null)?.aviso;
    return texto ? { tipo: "exito", texto } : null;
  });
  const [aDesactivar, establecerADesactivar] = useState<Usuario | null>(null);
  const [ocupado, establecerOcupado] = useState(false);

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<UsuarioListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      rol,
      esta_activo: activo,
    }),
    [pagina, diferidoBusqueda, rol, activo],
  );

  const { datos, cargando, error, recargar } = useLista(listaUsuarios, parametros);

  async function cambiarEstado(destino: Usuario, activar: boolean) {
    establecerOcupado(true);
    try {
      await establecerUsuarioActivo(destino.id, activar);
      establecerAviso({
        tipo: "exito",
        texto: activar
          ? `Usuario ${destino.nombre} reactivado.`
          : `Usuario ${destino.nombre} desactivado.`,
      });
      recargar();
    } catch (errorCapturado) {
      establecerAviso({ tipo: "error", texto: obtenerErrorMensaje(errorCapturado) });
    } finally {
      establecerOcupado(false);
      establecerADesactivar(null);
    }
  }

  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Usuarios"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Usuarios" }]}
        acciones={
          <Link to="/usuarios/nuevo" className={enlaceBotonClase}>
            Nuevo usuario
          </Link>
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante={aviso.tipo} alCerrar={() => establecerAviso(null)}>
            {aviso.texto}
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
          placeholder="Buscar por nombre o correo"
          aria-label="Buscar usuarios"
          className={campoClase(false)}
        />
        <select
          value={rol}
          onChange={(evento) => {
            establecerRol(evento.target.value as Rol | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por rol"
          className={campoClase(false)}
        >
          <option value="">Todos los roles</option>
          {ROLES_INTERNOS.map((valor) => (
            <option key={valor} value={valor}>
              {ETIQUETAS_ROL[valor]}
            </option>
          ))}
        </select>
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
          <option value="1">Activos</option>
          <option value="0">Inactivos</option>
        </select>
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Nombre</th>
                <th className={claseEncabezado}>Correo</th>
                <th className={claseEncabezado}>Rol</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Último acceso</th>
                <th className={claseEncabezado}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={6} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>Cargando usuarios...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>
                  No se encontraron usuarios.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => {
                  const esActual = actual?.id === fila.id;
                  return (
                    <tr key={fila.id}>
                      <td className={claseCelda}>
                        {fila.nombre}
                        {esActual && (
                          <span className="ml-1 text-xs text-slate-400">
                            (usted)
                          </span>
                        )}
                      </td>
                      <td className={claseCelda}>{fila.email}</td>
                      <td className={claseCelda}>{fila.etiqueta_rol}</td>
                      <td className={claseCelda}>
                        <EstadoInsignia
                          variante={fila.esta_activo ? "exito" : "error"}
                        >
                          {fila.esta_activo ? "Activo" : "Inactivo"}
                        </EstadoInsignia>
                      </td>
                      <td className={claseCelda}>
                        {formatoFechaHora(fila.ultimo_acceso_en)}
                      </td>
                      <td className={claseCelda}>
                        <div className="flex gap-2">
                          <Link
                            to={`/usuarios/${fila.id}/editar`}
                            className={enlacePequenoClase}
                          >
                            Editar
                          </Link>
                          {fila.esta_activo ? (
                            <Boton
                              tamano="sm"
                              variante="secundario"
                              disabled={ocupado || esActual}
                              title={
                                esActual
                                  ? "No puede desactivar su propia cuenta"
                                  : undefined
                              }
                              onClick={() => establecerADesactivar(fila)}
                            >
                              Desactivar
                            </Boton>
                          ) : (
                            <Boton
                              tamano="sm"
                              variante="secundario"
                              disabled={ocupado}
                              onClick={() => cambiarEstado(fila, true)}
                            >
                              Reactivar
                            </Boton>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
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

      {aDesactivar && (
        <ConfirmacionDialogo
          titulo="Desactivar usuario"
          mensaje={`El usuario ${aDesactivar.nombre} no podrá iniciar sesión, pero su historial se conservará. ¿Desea continuar?`}
          confirmacionEtiqueta="Desactivar"
          peligro
          cargando={ocupado}
          alConfirmacion={() => cambiarEstado(aDesactivar, false)}
          alCancelar={() => establecerADesactivar(null)}
        />
      )}
    </div>
  );
}
