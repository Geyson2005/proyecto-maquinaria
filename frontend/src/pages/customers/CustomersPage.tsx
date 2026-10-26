import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { ConfirmDialog } from "../../components/ConfirmDialog";
import { PageHeader } from "../../components/PageHeader";
import { Pagination } from "../../components/Pagination";
import { StatusBadge } from "../../components/StatusBadge";
import { TableMessage } from "../../components/TableMessage";
import { useDebouncedValue } from "../../hooks/useDebouncedValue";
import { useList } from "../../hooks/useList";
import {
  listCustomers,
  setCustomerActive,
} from "../../services/customerService";
import type { ActiveFilter } from "../../types/api";
import type {
  Customer,
  CustomerListParams,
  DocumentType,
} from "../../types/customers";
import { getErrorMessage } from "../../utils/errors";
import { DOCUMENT_TYPES } from "../../utils/labels";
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

export function CustomersPage() {
  const location = useLocation();
  const [search, setSearch] = useState("");
  const [active, setActive] = useState<ActiveFilter>("");
  const [documentType, setDocumentType] = useState<DocumentType | "">("");
  const [page, setPage] = useState(1);
  const [notice, setNotice] = useState<Notice | null>(() => {
    const text = (location.state as { notice?: string } | null)?.notice;
    return text ? { type: "success", text } : null;
  });
  const [toDeactivate, setToDeactivate] = useState<Customer | null>(null);
  const [busy, setBusy] = useState(false);

  const debouncedSearch = useDebouncedValue(search);

  const params = useMemo<CustomerListParams>(
    () => ({
      page,
      per_page: PER_PAGE,
      search: debouncedSearch.trim(),
      is_active: active,
      document_type: documentType,
    }),
    [page, debouncedSearch, active, documentType],
  );

  const { data, loading, error, reload } = useList(listCustomers, params);

  async function changeStatus(customer: Customer, activate: boolean) {
    setBusy(true);
    try {
      await setCustomerActive(customer.id, activate);
      setNotice({
        type: "success",
        text: activate
          ? `Cliente ${customer.name} reactivado.`
          : `Cliente ${customer.name} desactivado.`,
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
        title="Clientes"
        breadcrumb={[{ label: "Inicio", to: "/" }, { label: "Clientes" }]}
        actions={
          <Link to="/customers/new" className={linkButtonClass}>
            Nuevo cliente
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
          placeholder="Buscar por nombre o documento"
          aria-label="Buscar clientes"
          className={fieldClass(false)}
        />
        <select
          value={documentType}
          onChange={(event) => {
            setDocumentType(event.target.value as DocumentType | "");
            setPage(1);
          }}
          aria-label="Filtrar por tipo de documento"
          className={fieldClass(false)}
        >
          <option value="">Todos los documentos</option>
          {DOCUMENT_TYPES.map((type) => (
            <option key={type.value} value={type.value}>
              {type.label}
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
                <th className={thClass}>Documento</th>
                <th className={thClass}>Nombre</th>
                <th className={thClass}>Teléfono</th>
                <th className={thClass}>Correo</th>
                <th className={thClass}>Estado</th>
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
                <TableMessage colSpan={6}>Cargando clientes...</TableMessage>
              )}
              {!error && !loading && rows.length === 0 && (
                <TableMessage colSpan={6}>
                  No se encontraron clientes.
                </TableMessage>
              )}
              {!error &&
                rows.map((row) => (
                  <tr key={row.id}>
                    <td className={`${tdClass} whitespace-nowrap`}>
                      <span className="text-xs text-slate-500">
                        {row.document_type_label}
                      </span>{" "}
                      {row.document_number}
                    </td>
                    <td className={tdClass}>{row.name}</td>
                    <td className={tdClass}>{row.phone}</td>
                    <td className={tdClass}>{row.email ?? "—"}</td>
                    <td className={tdClass}>
                      <StatusBadge
                        variant={row.is_active ? "success" : "error"}
                      >
                        {row.is_active ? "Activo" : "Inactivo"}
                      </StatusBadge>
                    </td>
                    <td className={tdClass}>
                      <div className="flex gap-2">
                        <Link
                          to={`/customers/${row.id}`}
                          className={linkSmallClass}
                        >
                          Ver
                        </Link>
                        <Link
                          to={`/customers/${row.id}/edit`}
                          className={linkSmallClass}
                        >
                          Editar
                        </Link>
                        {row.is_active ? (
                          <Button
                            size="sm"
                            variant="secondary"
                            disabled={busy}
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

      {toDeactivate && (
        <ConfirmDialog
          title="Desactivar cliente"
          message={`El cliente ${toDeactivate.name} dejará de ofrecerse en nuevas operaciones, pero su historial se conservará. ¿Desea continuar?`}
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
