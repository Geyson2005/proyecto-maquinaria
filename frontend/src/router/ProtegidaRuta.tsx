import { Navigate, Outlet, useLocation } from "react-router";
import { CompletaPaginaIndicadorCarga } from "../components/CompletaPaginaIndicadorCarga";
import { useAutenticacion } from "../hooks/useAutenticacion";
import { ProhibidoPagina } from "../pages/ProhibidoPagina";
import type { Rol } from "../types/autenticacion";

interface PropiedadesProtegidaRuta {
  roles?: Rol[];
}


export function ProtegidaRuta({ roles }: PropiedadesProtegidaRuta) {
  const { estado, usuario } = useAutenticacion();
  const ubicacion = useLocation();

  if (estado === "cargando") {
    return <CompletaPaginaIndicadorCarga />;
  }

  if (usuario === null) {
    return (
      <Navigate
        to="/iniciar-sesion"
        replace
        state={{ from: ubicacion.pathname + ubicacion.search }}
      />
    );
  }

  if (roles && !roles.includes(usuario.rol)) {
    return <ProhibidoPagina />;
  }

  return <Outlet />;
}
