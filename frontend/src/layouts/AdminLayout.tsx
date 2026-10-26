import { useState } from "react";
import { NavLink, Outlet, useNavigate } from "react-router";
import { Button } from "../components/Button";
import { StatusBadge } from "../components/StatusBadge";
import { useAuth } from "../hooks/useAuth";
import { NAV_ITEMS } from "../utils/navigation";
import { ROLE_LABELS, hasRole } from "../utils/permissions";

const linkClass = ({ isActive }: { isActive: boolean }) =>
  `flex items-center rounded px-3 py-2 text-sm font-medium ${
    isActive
      ? "bg-blue-600 text-white"
      : "text-slate-300 hover:bg-slate-800 hover:text-white"
  }`;

export function AdminLayout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [menuOpen, setMenuOpen] = useState(false);

  const items = NAV_ITEMS.filter((item) => hasRole(user, ...item.roles));

  async function handleLogout() {
    try {
      await logout();
    } finally {
      navigate("/login", { replace: true });
    }
  }

  return (
    <div className="flex min-h-screen">
      {menuOpen && (
        <div
          className="fixed inset-0 z-30 bg-slate-900/40 md:hidden"
          onClick={() => setMenuOpen(false)}
        />
      )}

      <aside
        className={`fixed inset-y-0 left-0 z-40 w-56 transform bg-slate-900 transition-transform md:sticky md:top-0 md:h-screen md:translate-x-0 ${
          menuOpen ? "translate-x-0" : "-translate-x-full"
        }`}
      >
        <div className="border-b border-slate-800 px-4 py-4">
          <p className="text-sm font-semibold text-white">
            Sistema de Maquinaria
          </p>
        </div>
        <nav className="flex flex-col gap-1 p-3" aria-label="Menú principal">
          {items.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              className={linkClass}
              onClick={() => setMenuOpen(false)}
            >
              {item.label}
            </NavLink>
          ))}
        </nav>
      </aside>

      <div className="flex min-w-0 flex-1 flex-col">
        <header className="flex items-center justify-between border-b border-slate-200 bg-white px-4 py-2">
          <button
            type="button"
            className="rounded border border-slate-300 px-2 py-1 text-sm text-slate-700 md:hidden"
            onClick={() => setMenuOpen(true)}
            aria-label="Abrir menú"
          >
            ☰
          </button>
          <div className="ml-auto flex items-center gap-3">
            <div className="text-right leading-tight">
              <p className="text-sm font-medium text-slate-900">{user?.name}</p>
              <p className="text-xs text-slate-500">
                {user ? ROLE_LABELS[user.role] : ""}
              </p>
            </div>
            <StatusBadge variant="neutral">{user?.email}</StatusBadge>
            <Button variant="secondary" size="sm" onClick={handleLogout}>
              Cerrar sesión
            </Button>
          </div>
        </header>

        <main className="mx-auto w-full max-w-6xl flex-1 px-4 py-5">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
