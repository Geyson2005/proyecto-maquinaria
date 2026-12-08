import { useEffect, useState } from "react";
import { NavLink, Outlet, useLocation, useNavigate } from "react-router";
import { Boton } from "../components/Boton";
import { EstadoInsignia } from "../components/EstadoInsignia";
import { useAutenticacion } from "../hooks/useAutenticacion";
import { ELEMENTOS_NAVEGACION } from "../utils/navegacion";
import { ETIQUETAS_ROL, tieneRol } from "../utils/permisos";

const enlaceClase = ({ isActive }: { isActive: boolean }) =>
  `flex items-center rounded px-3 py-2 text-sm font-medium ${
    isActive
      ? "bg-blue-600 text-white"
      : "text-slate-300 hover:bg-slate-800 hover:text-white"
  }`;

export function AdministracionDisposicion() {
  const { usuario, cerrarSesion } = useAutenticacion();
  const navegar = useNavigate();
  const ubicacion = useLocation();
  const [menuAbierto, establecerMenuAbierto] = useState(false);

  const detalles = ELEMENTOS_NAVEGACION.filter((detalle) => tieneRol(usuario, ...detalle.roles));

  // El aviso de éxito viaja en el state de navegación. La página lo lee al abrirse y aquí se
  // elimina del historial, para que no reaparezca al recargar.
  useEffect(() => {
    const estadoLocal = ubicacion.state as { aviso?: unknown } | null;

    if (estadoLocal !== null && typeof estadoLocal === "object" && "aviso" in estadoLocal) {
      navegar(ubicacion.pathname + ubicacion.search, {
        replace: true,
        state: null,
      });
    }
  }, [ubicacion, navegar]);

  async function manejarCerrarSesion() {
    try {
      await cerrarSesion();
    } finally {
      navegar("/iniciar-sesion", { replace: true });
    }
  }

  return (
    <div className="flex min-h-screen">
      {menuAbierto && (
        <div
          className="fixed inset-0 z-30 bg-slate-900/40 md:hidden"
          onClick={() => establecerMenuAbierto(false)}
        />
      )}

      <aside
        className={`fixed inset-y-0 left-0 z-40 w-56 transform bg-slate-900 transition-transform md:sticky md:top-0 md:h-screen md:translate-x-0 ${
          menuAbierto ? "translate-x-0" : "-translate-x-full"
        }`}
      >
        <div className="border-b border-slate-800 px-4 py-4">
          <p className="text-sm font-semibold text-white">
            Sistema de Maquinaria
          </p>
          <p className="text-xs text-slate-400">Inventario y alquileres</p>
        </div>
        <nav className="flex flex-col gap-1 p-3" aria-label="Menú principal">
          {detalles.map((detalle) => (
            <NavLink
              key={detalle.to}
              to={detalle.to}
              end={detalle.fin}
              className={enlaceClase}
              onClick={() => establecerMenuAbierto(false)}
            >
              {detalle.etiqueta}
            </NavLink>
          ))}
        </nav>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-2">
          <button
            type="button"
            className="rounded border border-slate-300 px-2 py-1 text-sm text-slate-700 md:hidden"
            onClick={() => establecerMenuAbierto(true)}
            aria-label="Abrir menú"
          >
            ☰
          </button>
          <div className="ml-auto flex items-center gap-3">
            <div className="text-right leading-tight">
              <p className="text-sm font-medium text-slate-900">{usuario?.nombre}</p>
              <p className="text-xs text-slate-500">
                {usuario ? ETIQUETAS_ROL[usuario.rol] : ""}
              </p>
            </div>
            <EstadoInsignia variante="neutral">{usuario?.email}</EstadoInsignia>
            <Boton variante="secundario" tamano="sm" onClick={manejarCerrarSesion}>
              Cerrar sesión
            </Boton>
          </div>
        </header>

        <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-5">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
