import { useMemo, useState } from "react";
import { PageHeader } from "../../components/PageHeader";
import { Pagination } from "../../components/Pagination";
import { TableMessage } from "../../components/TableMessage";
import { useDebouncedValue } from "../../hooks/useDebouncedValue";
import { useList } from "../../hooks/useList";
import { listAuditLogs } from "../../services/auditService";
import type { AuditListParams, AuditLog } from "../../types/audit";
import { formatDateTime } from "../../utils/format";
import { cardClass, fieldClass, tdClass, thClass } from "../../utils/styles";

const PER_PAGE = 20;

function ChangesCell({ log }: { log: AuditLog }) {
  if (!log.old_values && !log.new_values) {
    return <span className="text-slate-400">—</span>;
  }

  return (
    <details>
      <summary className="cursor-pointer text-blue-700">Ver cambios</summary>
      <pre className="mt-1 max-w-md overflow-x-auto rounded bg-slate-50 p-2 text-xs text-slate-700">
        {JSON.stringify(
          { anterior: log.old_values, nuevo: log.new_values },
          null,
          2,
        )}
      </pre>
    </details>
  );
}

export function AuditLogsPage() {
  const [action, setAction] = useState("");
  const [entityType, setEntityType] = useState("");
  const [userId, setUserId] = useState("");
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [page, setPage] = useState(1);

  const debouncedAction = useDebouncedValue(action);
  const debouncedEntity = useDebouncedValue(entityType);
  const debouncedUser = useDebouncedValue(userId);

  const params = useMemo<AuditListParams>(
    () => ({
      page,
      per_page: PER_PAGE,
      action: debouncedAction.trim(),
      entity_type: debouncedEntity.trim(),
      user_id: debouncedUser.trim(),
      from,
      to,
    }),
    [page, debouncedAction, debouncedEntity, debouncedUser, from, to],
  );

  const { data, loading, error } = useList(listAuditLogs, params);
  const rows = data?.data ?? [];

  function onFilter(setter: (value: string) => void, value: string) {
    setter(value);
    setPage(1);
  }

  return (
    <div>
      <PageHeader
        title="Auditoría"
        breadcrumb={[{ label: "Inicio", to: "/" }, { label: "Auditoría" }]}
      />

      <div className="mb-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
        <input
          value={action}
          onChange={(event) => onFilter(setAction, event.target.value)}
          aria-label="Filtrar por acción"
          className={fieldClass(false)}
        />
        <input
          value={entityType}
          onChange={(event) => onFilter(setEntityType, event.target.value)}
          aria-label="Filtrar por entidad"
          className={fieldClass(false)}
        />
        <input
          type="number"
          min={1}
          value={userId}
          onChange={(event) => onFilter(setUserId, event.target.value)}
          aria-label="Filtrar por usuario"
          className={fieldClass(false)}
        />
        <input
          type="date"
          value={from}
          onChange={(event) => onFilter(setFrom, event.target.value)}
          aria-label="Fecha inicial"
          className={fieldClass(false)}
        />
        <input
          type="date"
          value={to}
          onChange={(event) => onFilter(setTo, event.target.value)}
          aria-label="Fecha final"
          className={fieldClass(false)}
        />
      </div>

      <div className={cardClass}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={thClass}>Fecha</th>
                <th className={thClass}>Usuario</th>
                <th className={thClass}>Acción</th>
                <th className={thClass}>Entidad</th>
                <th className={thClass}>ID</th>
                <th className={thClass}>IP</th>
                <th className={thClass}>Detalle</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TableMessage colSpan={7} tone="error">
                  {error}
                </TableMessage>
              )}
              {!error && loading && rows.length === 0 && (
                <TableMessage colSpan={7}>Cargando registros...</TableMessage>
              )}
              {!error && !loading && rows.length === 0 && (
                <TableMessage colSpan={7}>
                  No se encontraron registros.
                </TableMessage>
              )}
              {!error &&
                rows.map((log) => (
                  <tr key={log.id}>
                    <td className={`${tdClass} whitespace-nowrap`}>
                      {formatDateTime(log.created_at)}
                    </td>
                    <td className={tdClass}>{log.user?.name ?? "Sistema"}</td>
                    <td className={tdClass}>{log.action}</td>
                    <td className={tdClass}>{log.entity_type}</td>
                    <td className={tdClass}>{log.entity_id ?? "—"}</td>
                    <td className={tdClass}>{log.ip ?? "—"}</td>
                    <td className={tdClass}>
                      <ChangesCell log={log} />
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
    </div>
  );
}
