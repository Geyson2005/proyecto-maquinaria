import { render, screen } from "@testing-library/react";
import { MemoryRouter, Route, Routes } from "react-router";
import { describe, expect, it } from "vitest";
import { AuthContext, type AuthContextValue } from "../context/auth-context";
import { ProtectedRoute } from "../router/ProtectedRoute";
import type { Role, User } from "../types/auth";

function makeUser(role: Role): User {
  return {
    id: 1,
    name: "Usuario de prueba",
    email: "prueba@example.test",
    role,
    role_label: role,
    is_active: true,
    last_login_at: null,
    created_at: "2026-01-01T00:00:00+00:00",
    updated_at: "2026-01-01T00:00:00+00:00",
  };
}

function renderAt(path: string, value: Partial<AuthContextValue>) {
  const context: AuthContextValue = {
    user: null,
    status: "unauthenticated",
    login: async () => {},
    logout: async () => {},
    ...value,
  };

  return render(
    <AuthContext.Provider value={context}>
      <MemoryRouter initialEntries={[path]}>
        <Routes>
          <Route path="/login" element={<p>Pantalla de login</p>} />
          <Route element={<ProtectedRoute />}>
            <Route path="/" element={<p>Inicio privado</p>} />
            <Route element={<ProtectedRoute roles={["admin"]} />}>
              <Route path="/users" element={<p>Zona de administración</p>} />
            </Route>
          </Route>
        </Routes>
      </MemoryRouter>
    </AuthContext.Provider>,
  );
}

describe("ProtectedRoute", () => {
  it("muestra un indicador mientras se verifica la sesión", () => {
    renderAt("/", { status: "loading" });

    expect(screen.getByRole("status")).toBeInTheDocument();
  });

  it("redirige al login cuando no hay sesión", () => {
    renderAt("/", {});

    expect(screen.getByText("Pantalla de login")).toBeInTheDocument();
  });

  it("permite el acceso a un usuario autenticado", () => {
    renderAt("/", {
      status: "authenticated",
      user: makeUser("rental_manager"),
    });

    expect(screen.getByText("Inicio privado")).toBeInTheDocument();
  });

  it("permite la zona de administración al administrador", () => {
    renderAt("/users", { status: "authenticated", user: makeUser("admin") });

    expect(screen.getByText("Zona de administración")).toBeInTheDocument();
  });

  it("muestra acceso denegado cuando el rol no corresponde", () => {
    renderAt("/users", {
      status: "authenticated",
      user: makeUser("maintenance_technician"),
    });

    expect(screen.getByText(/acceso denegado/i)).toBeInTheDocument();
    expect(
      screen.queryByText("Zona de administración"),
    ).not.toBeInTheDocument();
  });
});
