import { Link } from "react-router";
import { StatusBadge } from "../components/StatusBadge";
import { useAuth } from "../hooks/useAuth";
import { useHealthCheck } from "../hooks/useHealthCheck";
import { NAV_ITEMS } from "../utils/navigation";
import { ROLE_LABELS, hasRole } from "../utils/permissions";
import { cardClass } from "../utils/styles";

export function HomePage() {
  const { user } = useAuth();
  const { state, retry } = useHealthCheck();

  const modules = NAV_ITEMS.filter(
    (item) => item.to !== "/" && hasRole(user, ...item.roles),
  );

  return (
    <div className="space-y-4">
      <section className={`${cardClass} p-4`}>
        <h1 className="text-lg font-semibold text-slate-900">
          Bienvenido, {user?.name}
        </h1>
      </section>

      <section className={`${cardClass} p-4`}>
        <h2 className="text-sm font-semibold text-slate-900">
          Estado de la API
        </h2>
        <div className="mt-2 flex items-center gap-3 text-sm">
          {state.status === "loading" && (
            <StatusBadge variant="neutral">Consultando...</StatusBadge>
          )}
          {state.status === "ok" && (
            <>
              <StatusBadge variant="success">Conectado</StatusBadge>
              <span className="text-slate-600">{state.data.message}</span>
            </>
          )}
          {state.status === "error" && (
            <>
              <StatusBadge variant="error">Sin conexión</StatusBadge>
              <span className="text-slate-600">{state.message}</span>
            </>
          )}
          <button
            type="button"
            onClick={retry}
            className="ml-auto rounded border border-slate-300 px-3 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Reintentar
          </button>
        </div>
      </section>
    </div>
  );
}
