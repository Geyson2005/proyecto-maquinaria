import { createBrowserRouter } from "react-router";
import { AdministracionDisposicion } from "../layouts/AdministracionDisposicion";
import { InicioSesionPagina } from "../pages/auth/InicioSesionPagina";
import { AuditoriaRegistrosPagina } from "../pages/audit/AuditoriaRegistrosPagina";
import { DisponibilidadPagina } from "../pages/availability/DisponibilidadPagina";
import { CategoriasPagina } from "../pages/categories/CategoriasPagina";
import { ClienteDetallePagina } from "../pages/customers/ClienteDetallePagina";
import { ClienteFormularioPagina } from "../pages/customers/ClienteFormularioPagina";
import { ClientesPagina } from "../pages/customers/ClientesPagina";
import { EquipoDetallePagina } from "../pages/equipment/EquipoDetallePagina";
import { EquipoFormularioPagina } from "../pages/equipment/EquipoFormularioPagina";
import { EquipoPagina } from "../pages/equipment/EquipoPagina";
import { InicioPagina } from "../pages/InicioPagina";
import { IncidenciaDetallePagina } from "../pages/incidents/IncidenciaDetallePagina";
import { IncidenciaFormularioPagina } from "../pages/incidents/IncidenciaFormularioPagina";
import { IncidenciasPagina } from "../pages/incidents/IncidenciasPagina";
import { MantenimientoDetallePagina } from "../pages/maintenance/MantenimientoDetallePagina";
import { MantenimientoFormularioPagina } from "../pages/maintenance/MantenimientoFormularioPagina";
import { MantenimientosPagina } from "../pages/maintenance/MantenimientosPagina";
import { NoEncontradoPagina } from "../pages/NoEncontradoPagina";
import { PagosPagina } from "../pages/payments/PagosPagina";
import { AtencionPagina } from "../pages/public/AtencionPagina";
import { AlquilerDetallePagina } from "../pages/rentals/AlquilerDetallePagina";
import { AlquilerFormularioPagina } from "../pages/rentals/AlquilerFormularioPagina";
import { AlquileresPagina } from "../pages/rentals/AlquileresPagina";
import { AlquilerSolicitudDetallePagina } from "../pages/requests/AlquilerSolicitudDetallePagina";
import { AlquilerSolicitudFormularioPagina } from "../pages/requests/AlquilerSolicitudFormularioPagina";
import { AlquilerSolicitudesPagina } from "../pages/requests/AlquilerSolicitudesPagina";
import { CancelacionesPagina } from "../pages/reservations/CancelacionesPagina";
import { ReservaDetallePagina } from "../pages/reservations/ReservaDetallePagina";
import { ReservaFormularioPagina } from "../pages/reservations/ReservaFormularioPagina";
import { ReservasPagina } from "../pages/reservations/ReservasPagina";
import { UsuarioFormularioPagina } from "../pages/users/UsuarioFormularioPagina";
import { UsuariosPagina } from "../pages/users/UsuariosPagina";
import { ROLES_GESTION_MANTENIMIENTO } from "../utils/mantenimientoRoles";
import {
  SOLO_ADMINISTRADOR,
  ROLES_CLIENTES,
  ROLES_INTERNOS,
} from "../utils/permisos";
import { ROLES_ALQUILERES } from "../utils/alquilerRoles";
import { ProtegidaRuta } from "./ProtegidaRuta";

import type { RouteObject } from "react-router";
import { SECCIONES_ANTERIORES } from "../utils/navegacion";
import { RedireccionRutaAnterior } from "./RedireccionRutaAnterior";

export const rutas: RouteObject[] = [
  ...Object.entries(SECCIONES_ANTERIORES).map(([anterior]) => ({
    path: anterior + "/*", element: <RedireccionRutaAnterior />,
  })),
  { path: "/iniciar-sesion", element: <InicioSesionPagina /> },
  // Página pública: no requiere sesión (el asistente de Botpress se carga aquí, nunca en el panel interno).
  { path: "/atencion", element: <AtencionPagina /> },
  {
    element: <ProtegidaRuta />,
    children: [
      {
        element: <AdministracionDisposicion />,
        children: [
          { index: true, element: <InicioPagina /> },
          {
            element: <ProtegidaRuta roles={SOLO_ADMINISTRADOR} />,
            children: [
              { path: "usuarios", element: <UsuariosPagina /> },
              { path: "usuarios/nuevo", element: <UsuarioFormularioPagina /> },
              { path: "usuarios/:id/editar", element: <UsuarioFormularioPagina /> },
              { path: "auditoria", element: <AuditoriaRegistrosPagina /> },
              { path: "equipos/nuevo", element: <EquipoFormularioPagina /> },
              { path: "equipos/:id/editar", element: <EquipoFormularioPagina /> },
            ],
          },
          {
            element: <ProtegidaRuta roles={ROLES_CLIENTES} />,
            children: [
              { path: "clientes", element: <ClientesPagina /> },
              { path: "clientes/nuevo", element: <ClienteFormularioPagina /> },
              { path: "clientes/:id", element: <ClienteDetallePagina /> },
              { path: "clientes/:id/editar", element: <ClienteFormularioPagina /> },
            ],
          },
          {
            element: <ProtegidaRuta roles={ROLES_ALQUILERES} />,
            children: [
              { path: "solicitudes-alquiler", element: <AlquilerSolicitudesPagina /> },
              {
                path: "solicitudes-alquiler/nuevo",
                element: <AlquilerSolicitudFormularioPagina />,
              },
              {
                path: "solicitudes-alquiler/:id",
                element: <AlquilerSolicitudDetallePagina />,
              },
              {
                path: "solicitudes-alquiler/:id/editar",
                element: <AlquilerSolicitudFormularioPagina />,
              },
              { path: "reservas", element: <ReservasPagina /> },
              { path: "reservas/nuevo", element: <ReservaFormularioPagina /> },
              {
                path: "reservas/cancelaciones",
                element: <CancelacionesPagina />,
              },
              { path: "reservas/:id", element: <ReservaDetallePagina /> },
              { path: "alquileres", element: <AlquileresPagina /> },
              { path: "alquileres/nuevo", element: <AlquilerFormularioPagina /> },
              { path: "alquileres/:id", element: <AlquilerDetallePagina /> },
              { path: "pagos", element: <PagosPagina /> },
            ],
          },
          {
            element: <ProtegidaRuta roles={ROLES_GESTION_MANTENIMIENTO} />,
            children: [
              { path: "mantenimientos/nuevo", element: <MantenimientoFormularioPagina /> },
            ],
          },
          {
            element: <ProtegidaRuta roles={ROLES_INTERNOS} />,
            children: [
              { path: "categorias", element: <CategoriasPagina /> },
              { path: "equipos", element: <EquipoPagina /> },
              { path: "equipos/:id", element: <EquipoDetallePagina /> },
              { path: "disponibilidad", element: <DisponibilidadPagina /> },
              { path: "incidencias", element: <IncidenciasPagina /> },
              { path: "incidencias/nuevo", element: <IncidenciaFormularioPagina /> },
              { path: "incidencias/:id", element: <IncidenciaDetallePagina /> },
              { path: "mantenimientos", element: <MantenimientosPagina /> },
              { path: "mantenimientos/:id", element: <MantenimientoDetallePagina /> },
            ],
          },
          ...Object.values(SECCIONES_ANTERIORES).flatMap((seccion) =>
            ["new", ":id/edit", "cancellations"].map((sufijo) => ({
              path: seccion + "/" + sufijo, element: <RedireccionRutaAnterior />,
            })),
          ),
          { path: "*", element: <NoEncontradoPagina /> },
        ],
      },
    ],
  },
];

export const router = createBrowserRouter(rutas);
