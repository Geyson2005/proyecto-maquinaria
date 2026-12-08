import { render, screen } from "@testing-library/react";
import { MemoryRouter, Route, Routes } from "react-router";
import { describe, expect, it } from "vitest";
import { AutenticacionContexto, type AutenticacionContextoValor } from "../context/autenticacionContexto";
import { ProtegidaRuta } from "../router/ProtegidaRuta";
import type { Rol, Usuario } from "../types/autenticacion";

function crearUsuario(rol: Rol): Usuario {
  return {
    id: 1,
    nombre: "Usuario de prueba",
    email: "prueba@example.test",
    rol,
    etiqueta_rol: rol,
    esta_activo: true,
    ultimo_acceso_en: null,
    created_at: "2026-01-01T00:00:00+00:00",
    updated_at: "2026-01-01T00:00:00+00:00",
  };
}

function renderEn(ruta: string, valor: Partial<AutenticacionContextoValor>) {
  const contexto: AutenticacionContextoValor = {
    usuario: null,
    estado: "sin_autenticar",
    inicioSesion: async () => {},
    cerrarSesion: async () => {},
    ...valor,
  };

  return render(
    <AutenticacionContexto.Provider value={contexto}>
      <MemoryRouter initialEntries={[ruta]}>
        <Routes>
          <Route path="/iniciar-sesion" element={<p>Pantalla de login</p>} />
          <Route element={<ProtegidaRuta />}>
            <Route path="/" element={<p>Inicio privado</p>} />
            <Route element={<ProtegidaRuta roles={["administrador"]} />}>
              <Route path="/usuarios" element={<p>Zona de administración</p>} />
            </Route>
          </Route>
        </Routes>
      </MemoryRouter>
    </AutenticacionContexto.Provider>,
  );
}

describe("ProtectedRoute", () => {
  it("muestra un indicador mientras se verifica la sesión", () => {
    renderEn("/", { estado: "cargando" });

    expect(screen.getByRole("status")).toBeInTheDocument();
  });

  it("redirige al login cuando no hay sesión", () => {
    renderEn("/", {});

    expect(screen.getByText("Pantalla de login")).toBeInTheDocument();
  });

  it("permite el acceso a un usuario autenticado", () => {
    renderEn("/", {
      estado: "autenticado",
      usuario: crearUsuario("encargado_alquileres"),
    });

    expect(screen.getByText("Inicio privado")).toBeInTheDocument();
  });

  it("permite la zona de administración al administrador", () => {
    renderEn("/usuarios", { estado: "autenticado", usuario: crearUsuario("administrador") });

    expect(screen.getByText("Zona de administración")).toBeInTheDocument();
  });

  it("muestra acceso denegado cuando el rol no corresponde", () => {
    renderEn("/usuarios", {
      estado: "autenticado",
      usuario: crearUsuario("tecnico_mantenimiento"),
    });

    expect(screen.getByText(/acceso denegado/i)).toBeInTheDocument();
    expect(
      screen.queryByText("Zona de administración"),
    ).not.toBeInTheDocument();
  });
});
