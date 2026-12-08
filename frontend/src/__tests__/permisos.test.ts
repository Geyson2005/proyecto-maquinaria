import { describe, expect, it } from "vitest";
import type { Rol, Usuario } from "../types/autenticacion";
import { ELEMENTOS_NAVEGACION } from "../utils/navegacion";
import { tieneRol } from "../utils/permisos";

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

describe("hasRole", () => {
  it("devuelve falso sin usuario", () => {
    expect(tieneRol(null, "administrador")).toBe(false);
  });

  it("comprueba si el rol está entre los indicados", () => {
    expect(tieneRol(crearUsuario("administrador"), "administrador")).toBe(true);
    expect(tieneRol(crearUsuario("encargado_alquileres"), "administrador", "encargado_alquileres")).toBe(
      true,
    );
    expect(tieneRol(crearUsuario("tecnico_mantenimiento"), "administrador")).toBe(false);
  });
});

describe("menú por rol", () => {
  it("el técnico ve mantenimiento y los módulos operativos que le corresponden", () => {
    const etiquetas = ELEMENTOS_NAVEGACION.filter((detalle) =>
      tieneRol(crearUsuario("tecnico_mantenimiento"), ...detalle.roles),
    ).map((detalle) => detalle.etiqueta);
    expect(etiquetas).toEqual(["Inicio", "Categorías", "Equipos", "Disponibilidad", "Incidencias", "Mantenimientos"]);
  });

  it("el administrador ve todos los módulos", () => {
    const detalles = ELEMENTOS_NAVEGACION.filter((detalle) =>
      tieneRol(crearUsuario("administrador"), ...detalle.roles),
    );
    expect(detalles).toHaveLength(ELEMENTOS_NAVEGACION.length);
  });
});
