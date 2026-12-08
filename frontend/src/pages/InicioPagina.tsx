import { Link } from "react-router";
import { PanelControl } from "../components/PanelControl";
import { EstadoInsignia } from "../components/EstadoInsignia";
import { useAutenticacion } from "../hooks/useAutenticacion";
import { useVerificarSalud } from "../hooks/useVerificarSalud";
import { ELEMENTOS_NAVEGACION } from "../utils/navegacion";
import { ETIQUETAS_ROL, tieneRol } from "../utils/permisos";
import { tarjetaClase } from "../utils/estilos";

export function InicioPagina() {
  const { usuario } = useAutenticacion();
  const { estado: estadoSalud, reintentar } = useVerificarSalud();

  const modulos = ELEMENTOS_NAVEGACION.filter(
    (detalle) => detalle.to !== "/" && tieneRol(usuario, ...detalle.roles),
  );

  return (
    <div className="space-y-4">
      <section className={`${tarjetaClase} p-4`}>
        <h1 className="text-lg font-semibold text-slate-900">
          Bienvenido, {usuario?.nombre}
        </h1>
        <p className="mt-1 text-sm text-slate-600">
          Rol: {usuario ? ETIQUETAS_ROL[usuario.rol] : ""}.
        </p>
      </section>

      <PanelControl />

      <section className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        {modulos.map((detalle) => (
          <Link
            key={detalle.to}
            to={detalle.to}
            className={`${tarjetaClase} p-4 hover:border-blue-300`}
          >
            <h2 className="text-sm font-semibold text-slate-900">
              {detalle.etiqueta}
            </h2>
            <p className="mt-1 text-xs text-slate-500">{detalle.descripcion}</p>
          </Link>
        ))}
      </section>

      <section className={`${tarjetaClase} p-4`}>
        <h2 className="text-sm font-semibold text-slate-900">
          Estado de la API
        </h2>
        <div className="mt-2 flex items-center gap-3 text-sm">
          {estadoSalud.estado === "cargando" && (
            <EstadoInsignia variante="neutral">Consultando...</EstadoInsignia>
          )}
          {estadoSalud.estado === "ok" && (
            <>
              <EstadoInsignia variante="exito">Conectado</EstadoInsignia>
              <span className="text-slate-600">{estadoSalud.datos.message}</span>
            </>
          )}
          {estadoSalud.estado === "error" && (
            <>
              <EstadoInsignia variante="error">Sin conexión</EstadoInsignia>
              <span className="text-slate-600">{estadoSalud.message}</span>
            </>
          )}
          <button
            type="button"
            onClick={reintentar}
            className="ml-auto rounded border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Reintentar
          </button>
        </div>
      </section>
    </div>
  );
}
