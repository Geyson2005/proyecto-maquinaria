import { useMemo, useState } from "react";
import { Link, useParams } from "react-router";
import { Alert } from "../../components/Alert";
import { PageHeader } from "../../components/PageHeader";
import { Pagination } from "../../components/Pagination";
import { StatusBadge } from "../../components/StatusBadge";
import { TableMessage } from "../../components/TableMessage";
import { useList } from "../../hooks/useList";
import { useResource } from "../../hooks/useResource";
import {
  getCustomer,
  listCustomerRentals,
} from "../../services/customerService";
import type { RentalListParams } from "../../types/customers";
import { formatDateTime } from "../../utils/format";
import {
  cardClass,
  linkButtonClass,
  tdClass,
  thClass,
} from "../../utils/styles";
import { NotFoundPage } from "../NotFoundPage";

const PER_PAGE = 10;

function Field({ label, value }: { label: string; value: string | null }) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{label}</dt>
      <dd className="text-sm text-slate-900">
        {value && value !== "" ? value : "—"}
      </dd>
    </div>
  );
}

function RentalHistory({ customerId }: { customerId: number }) {
  const [page, setPage] = useState(1);
  const params = useMemo<RentalListParams>(
    () => ({ customerId, page, per_page: PER_PAGE }),
    [customerId, page],
  );
  const { data, loading, error } = useList(listCustomerRentals, params);
  const rows = data?.data ?? [];

  return (
    <section className={`${cardClass} mt-4`}>
      <h2 className="border-b border-slate-200 px-4 py-3 text-sm font-semibold text-slate-900">
        Historial de alquileres
      </h2>
      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={thClass}>Código</th>
              <th className={thClass}>Inicio</th>
              <th className={thClass}>Devolución prevista</th>
              <th className={thClass}>Estado</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {error && (
              <TableMessage colSpan={4} tone="error">
                {error}
              </TableMessage>
            )}
            {!error && loading && rows.length === 0 && (
              <TableMessage colSpan={4}>Cargando historial...</TableMessage>
            )}
            {!error && !loading && rows.length === 0 && (
              <TableMessage colSpan={4}>
                El cliente no tiene alquileres registrados.
              </TableMessage>
            )}
            {!error &&
              rows.map((rental) => (
                <tr key={rental.id}>
                  <td className={tdClass}>{rental.code}</td>
                  <td className={tdClass}>
                    {formatDateTime(rental.start_date)}
                  </td>
                  <td className={tdClass}>
                    {formatDateTime(rental.expected_return_date)}
                  </td>
                  <td className={tdClass}>{rental.status}</td>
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
    </section>
  );
}

export function CustomerDetailPage() {
  const { id } = useParams();
  const customerId = Number(id);
  const {
    data: customer,
    loading,
    error,
  } = useResource(getCustomer, customerId);

  if (!Number.isInteger(customerId)) {
    return <NotFoundPage />;
  }

  return (
    <div>
      <PageHeader
        title={customer ? customer.name : "Cliente"}
        breadcrumb={[
          { label: "Inicio", to: "/" },
          { label: "Clientes", to: "/customers" },
          { label: "Detalle" },
        ]}
        actions={
          customer && (
            <Link
              to={`/customers/${customer.id}/edit`}
              className={linkButtonClass}
            >
              Editar
            </Link>
          )
        }
      />

      {loading && <p className="text-sm text-slate-500">Cargando cliente...</p>}
      {error && <Alert variant="error">{error}</Alert>}

      {customer && (
        <>
          <section className={`${cardClass} p-4`}>
            <div className="mb-3 flex items-center gap-2">
              <StatusBadge variant={customer.is_active ? "success" : "error"}>
                {customer.is_active ? "Activo" : "Inactivo"}
              </StatusBadge>
              <span className="text-xs text-slate-500">
                Registrado el {formatDateTime(customer.created_at)}
              </span>
            </div>
            <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
              <Field
                label={customer.document_type_label}
                value={customer.document_number}
              />
              <Field
                label="Persona de contacto"
                value={customer.contact_name}
              />
              <Field label="Teléfono" value={customer.phone} />
              <Field label="Correo electrónico" value={customer.email} />
              <Field label="Dirección" value={customer.address} />
              <Field label="Notas" value={customer.notes} />
            </dl>
          </section>

          <RentalHistory customerId={customer.id} />
        </>
      )}
    </div>
  );
}
