import { describe, expect, it } from "vitest";
import type { Role, User } from "../types/auth";
import { NAV_ITEMS } from "../utils/navigation";
import { hasRole } from "../utils/permissions";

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

describe("hasRole", () => {
  it("devuelve falso sin usuario", () => {
    expect(hasRole(null, "admin")).toBe(false);
  });

  it("comprueba si el rol está entre los indicados", () => {
    expect(hasRole(makeUser("admin"), "admin")).toBe(true);
    expect(hasRole(makeUser("rental_manager"), "admin", "rental_manager")).toBe(
      true,
    );
    expect(hasRole(makeUser("maintenance_technician"), "admin")).toBe(false);
  });
});

describe("menú por rol", () => {
  it("el técnico solo ve Inicio y Categorías", () => {
    const labels = NAV_ITEMS.filter((item) =>
      hasRole(makeUser("maintenance_technician"), ...item.roles),
    ).map((item) => item.label);
    expect(labels).toEqual(["Inicio", "Categorías"]);
  });

  it("el administrador ve todos los módulos", () => {
    const items = NAV_ITEMS.filter((item) =>
      hasRole(makeUser("admin"), ...item.roles),
    );
    expect(items).toHaveLength(NAV_ITEMS.length);
  });
});
