import { useMemo, useState } from "react";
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
import {
  deleteCategory,
  listCategories,
  setCategoryActive,
} from "../../services/categoryService";
import type { ActiveFilter } from "../../types/api";
import type { Category, CategoryListParams } from "../../types/categories";
import { getErrorMessage } from "../../utils/errors";
import { hasRole } from "../../utils/permissions";
import { cardClass, fieldClass, tdClass, thClass } from "../../utils/styles";
import { CategoryFormModal } from "./CategoryFormModal";

const PER_PAGE = 15;

interface Notice {
  type: "success" | "error";
  text: string;
}

interface FormTarget {
  category: Category | null;
}

export function CategoriesPage() {
  const { user } = useAuth();
  const isAdmin = hasRole(user, "admin");

  const [search, setSearch] = useState("");
  const [active, setActive] = useState<ActiveFilter>("");
  const [page, setPage] = useState(1);
  const [notice, setNotice] = useState<Notice | null>(null);
  const [formTarget, setFormTarget] = useState<FormTarget | null>(null);
  const [toDelete, setToDelete] = useState<Category | null>(null);
  const [busy, setBusy] = useState(false);

  const debouncedSearch = useDebouncedValue(search);

  const params = useMemo<CategoryListParams>(
    () => ({
      page,
      per_page: PER_PAGE,
      search: debouncedSearch.trim(),
      is_active: active,
    }),
    [page, debouncedSearch, active],
  );

  const { data, loading, error, reload } = useList(listCategories, params);

  async function changeStatus(category: Category, activate: boolean) {
    setBusy(true);
    try {
      await setCategoryActive(category.id, activate);
      setNotice({
        type: "success",
        text: activate
          ? `Categoría ${category.name} activada.`
          : `Categoría ${category.name} desactivada.`,
      });
      reload();
    } catch (err) {
      setNotice({ type: "error", text: getErrorMessage(err) });
    } finally {
      setBusy(false);
    }
  }

  async function confirmDelete(category: Category) {
    setBusy(true);
    try {
      await deleteCategory(category.id);
      setNotice({
        type: "success",
        text: `Categoría ${category.name} eliminada.`,
      });
      reload();
    } catch (err) {
      setNotice({ type: "error", text: getErrorMessage(err) });
    } finally {
      setBusy(false);
      setToDelete(null);
    }
  }

  const rows = data?.data ?? [];
  const columns = isAdmin ? 5 : 4;

  return (
    <div>
      <PageHeader
        title="Categorías de equipos"
        breadcrumb={[{ label: "Inicio", to: "/" }, { label: "Categorías" }]}
        actions={
          isAdmin && (
            <Button onClick={() => setFormTarget({ category: null })}>
              Nueva categoría
            </Button>
          )
        }
      />

      {notice && (
        <div className="mb-3">
          <Alert variant={notice.type} onClose={() => setNotice(null)}>
            {notice.text}
          </Alert>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-2">
        <input
          type="search"
          value={search}
          onChange={(event) => {
            setSearch(event.target.value);
            setPage(1);
          }}
          placeholder="Buscar por nombre"
          aria-label="Buscar categorías"
          className={fieldClass(false)}
        />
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
          <option value="1">Activas</option>
          <option value="0">Inactivas</option>
        </select>
      </div>

      <div className={cardClass}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={thClass}>Nombre</th>
                <th className={thClass}>Descripción</th>
                <th className={thClass}>Equipos</th>
                <th className={thClass}>Estado</th>
                {isAdmin && <th className={thClass}>Acciones</th>}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TableMessage colSpan={columns} tone="error">
                  {error}
                </TableMessage>
              )}
              {!error && loading && rows.length === 0 && (
                <TableMessage colSpan={columns}>
                  Cargando categorías...
                </TableMessage>
              )}
              {!error && !loading && rows.length === 0 && (
                <TableMessage colSpan={columns}>
                  No se encontraron categorías.
                </TableMessage>
              )}
              {!error &&
                rows.map((row) => (
                  <tr key={row.id}>
                    <td className={tdClass}>{row.name}</td>
                    <td className={tdClass}>{row.description ?? "—"}</td>
                    <td className={tdClass}>
                      {row.equipment_count === 0
                        ? "Sin equipos asociados"
                        : row.equipment_count}
                    </td>
                    <td className={tdClass}>
                      <StatusBadge
                        variant={row.is_active ? "success" : "error"}
                      >
                        {row.is_active ? "Activa" : "Inactiva"}
                      </StatusBadge>
                    </td>
                    {isAdmin && (
                      <td className={tdClass}>
                        <div className="flex gap-2">
                          <Button
                            size="sm"
                            variant="secondary"
                            disabled={busy}
                            onClick={() => setFormTarget({ category: row })}
                          >
                            Editar
                          </Button>
                          <Button
                            size="sm"
                            variant="secondary"
                            disabled={busy}
                            onClick={() => changeStatus(row, !row.is_active)}
                          >
                            {row.is_active ? "Desactivar" : "Activar"}
                          </Button>
                          <Button
                            size="sm"
                            variant="secondary"
                            disabled={busy}
                            onClick={() => setToDelete(row)}
                          >
                            Eliminar
                          </Button>
                        </div>
                      </td>
                    )}
                  </tr>
                ))}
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

      {formTarget && (
        <CategoryFormModal
          key={formTarget.category?.id ?? "new"}
          category={formTarget.category}
          onClose={() => setFormTarget(null)}
          onSaved={(message) => {
            setFormTarget(null);
            setNotice({ type: "success", text: message });
            reload();
          }}
        />
      )}

      {toDelete && (
        <ConfirmDialog
          title="Eliminar categoría"
          message={`Se eliminará la categoría ${toDelete.name}. Si tiene equipos asociados, el sistema no lo permitirá y deberá desactivarla.`}
          confirmLabel="Eliminar"
          danger
          loading={busy}
          onConfirm={() => confirmDelete(toDelete)}
          onCancel={() => setToDelete(null)}
        />
      )}
    </div>
  );
}
