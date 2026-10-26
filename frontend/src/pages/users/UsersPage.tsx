import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { ConfirmDialog } from "../../components/ConfirmDialog";
import { PageHeader } from "../../components/PageHeader";
import { Pagination } from "../../components/Pagination";
import { StatusBadge } from "../../components/StatusBadge";
import { TableMessage } from "../../components/TableMessage";
import { useAuth } from "../../hooks/useAuth";
import { useDebouncedValue } from "../../hooks/useDebouncedValue";
import { useList } from "../../hooks/useList";
import { listUsers, setUserActive } from "../../services/userService";
import type { ActiveFilter } from "../../types/api";
import type { Role, User } from "../../types/auth";
import type { UserListParams } from "../../types/users";
import { getErrorMessage } from "../../utils/errors";
import { formatDateTime } from "../../utils/format";
import { INTERNAL_ROLES, ROLE_LABELS } from "../../utils/permissions";
import {
  cardClass,
  fieldClass,
  linkButtonClass,
  linkSmallClass,
  tdClass,
  thClass,
} from "../../utils/styles";

const PER_PAGE = 15;

interface Notice {
  type: "success" | "error";
  text: string;
}

export function UsersPage() {
  const { user: me } = useAuth();
  const location = useLocation();
  const [search, setSearch] = useState("");
  const [role, setRole] = useState<Role | "">("");
  const [active, setActive] = useState<ActiveFilter>("");
  const [page, setPage] = useState(1);
  const [notice, setNotice] = useState<Notice | null>(() => {
    const text = (location.state as { notice?: string } | null)?.notice;
    return text ? { type: "success", text } : null;
  });
  const [toDeactivate, setToDeactivate] = useState<User | null>(null);
  const [busy, setBusy] = useState(false);

  const debouncedSearch = useDebouncedValue(search);

  const params = useMemo<UserListParams>(
    () => ({
      page,
      per_page: PER_PAGE,
      search: debouncedSearch.trim(),
      role,
      is_active: active,
    }),
    [page, debouncedSearch, role, active],
  );

  const { data, loading, error, reload } = useList(listUsers, params);

  async function changeStatus(target: User, activate: boolean) {
    setBusy(true);
    try {
      await setUserActive(target.id, activate);
      setNotice({
        type: "success",
        text: activate
          ? `Usuario ${target.name} reactivado.`
          : `Usuario ${target.name} desactivado.`,
      });
      reload();
    } catch (err) {
      setNotice({ type: "error", text: getErrorMessage(err) });
    } finally {
      setBusy(false);
      setToDeactivate(null);
    }
  }

  const rows = data?.data ?? [];

  return (
    <div>
      <PageHeader
        title="Usuarios"
        breadcrumb={[{ label: "Inicio", to: "/" }, { label: "Usuarios" }]}
        actions={
          <Link to="/users/new" className={linkButtonClass}>
            Nuevo usuario
          </Link>
        }
      />

      {notice && (
        <div className="mb-3">
          <Alert variant={notice.type} onClose={() => setNotice(null)}>
            {notice.text}
          </Alert>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-3">
        <input
          type="search"
          value={search}
          onChange={(event) => {
            setSearch(event.target.value);
            setPage(1);
          }}
          placeholder="Buscar por nombre o correo"
          aria-label="Buscar usuarios"
          className={fieldClass(false)}
        />
        <select
          value={role}
          onChange={(event) => {
            setRole(event.target.value as Role | "");
            setPage(1);
          }}
          aria-label="Filtrar por rol"
          className={fieldClass(false)}
        >
          <option value="">Todos los roles</option>
          {INTERNAL_ROLES.map((value) => (
            <option key={value} value={value}>
              {ROLE_LABELS[value]}
            </option>
          ))}
        </select>
        <select
          value={active}
          onChange={(event) => {
            setActive(event.target.value as ActiveFilter);
            setPage(1);
          }}
          aria-label="Filtrar por estado"
          className={fieldClass(false)}
        >
          <option value="">Todos los estados</option>
          <option value="1">Activos</option>
          <option value="0">Inactivos</option>
        </select>
      </div>

      <div className={cardClass}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={thClass}>Nombre</th>
                <th className={thClass}>Correo</th>
                <th className={thClass}>Rol</th>
                <th className={thClass}>Estado</th>
                <th className={thClass}>Último acceso</th>
                <th className={thClass}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TableMessage colSpan={6} tone="error">
                  {error}
                </TableMessage>
              )}
              {!error && loading && rows.length === 0 && (
                <TableMessage colSpan={6}>Cargando usuarios...</TableMessage>
              )}
              {!error && !loading && rows.length === 0 && (
                <TableMessage colSpan={6}>
                  No se encontraron usuarios.
                </TableMessage>
              )}
              {!error &&
                rows.map((row) => {
                  const isMe = me?.id === row.id;
                  return (
                    <tr key={row.id}>
                      <td className={tdClass}>
                        {row.name}
                        {isMe && (
                          <span className="ml-1 text-xs text-slate-400">
                            (usted)
                          </span>
                        )}
                      </td>
                      <td className={tdClass}>{row.email}</td>
                      <td className={tdClass}>{row.role_label}</td>
                      <td className={tdClass}>
                        <StatusBadge
                          variant={row.is_active ? "success" : "error"}
                        >
                          {row.is_active ? "Activo" : "Inactivo"}
                        </StatusBadge>
                      </td>
                      <td className={tdClass}>
                        {formatDateTime(row.last_login_at)}
                      </td>
                      <td className={tdClass}>
                        <div className="flex gap-2">
                          <Link
                            to={`/users/${row.id}/edit`}
                            className={linkSmallClass}
                          >
                            Editar
                          </Link>
                          {row.is_active ? (
                            <Button
                              size="sm"
                              variant="secondary"
                              disabled={busy || isMe}
                              title={
                                isMe
                                  ? "No puede desactivar su propia cuenta"
                                  : undefined
                              }
                              onClick={() => setToDeactivate(row)}
                            >
                              Desactivar
                            </Button>
                          ) : (
                            <Button
                              size="sm"
                              variant="secondary"
                              disabled={busy}
                              onClick={() => changeStatus(row, true)}
                            >
                              Reactivar
                            </Button>
                          )}
                        </div>
                      </td>
                    </tr>
                  );
                })}
            </tbody>
          </table>
        </div>
        {data && (
          <Pagination
            meta={data.meta}
            onPageChange={setPage}
            disabled={loading}
          />
        )}
      </div>

      {toDeactivate && (
        <ConfirmDialog
          title="Desactivar usuario"
          message={`El usuario ${toDeactivate.name} no podrá iniciar sesión, pero su historial se conservará. ¿Desea continuar?`}
          confirmLabel="Desactivar"
          danger
          loading={busy}
          onConfirm={() => changeStatus(toDeactivate, false)}
          onCancel={() => setToDeactivate(null)}
        />
      )}
    </div>
  );
}
