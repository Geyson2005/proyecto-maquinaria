import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { FormField } from "../../components/FormField";
import { PageHeader } from "../../components/PageHeader";
import { useResource } from "../../hooks/useResource";
import {
  createCustomer,
  getCustomer,
  updateCustomer,
} from "../../services/customerService";
import type { CustomerPayload, DocumentType } from "../../types/customers";
import { getErrorMessage, getFieldErrors } from "../../utils/errors";
import { DOCUMENT_TYPES } from "../../utils/labels";
import { cardClass, fieldClass } from "../../utils/styles";
import { validateCustomerForm, type FieldErrors } from "../../utils/validators";
import { NotFoundPage } from "../NotFoundPage";

const EMPTY: CustomerPayload = {
  document_type: "dni",
  document_number: "",
  name: "",
  contact_name: "",
  phone: "",
  email: "",
  address: "",
  notes: "",
};

interface CustomerFormProps {
  initial: CustomerPayload;
  customerId: number | null;
}

function CustomerForm({ initial, customerId }: CustomerFormProps) {
  const navigate = useNavigate();
  const [values, setValues] = useState<CustomerPayload>(initial);
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const isEdit = customerId !== null;

  function update<K extends keyof CustomerPayload>(
    key: K,
    value: CustomerPayload[K],
  ) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormError(null);

    const validation = validateCustomerForm(values);
    setErrors(validation);
    if (Object.keys(validation).length > 0) {
      return;
    }

    setSaving(true);
    try {
      const payload: CustomerPayload = {
        ...values,
        document_number: values.document_number.trim(),
        name: values.name.trim(),
        contact_name: values.contact_name.trim(),
        phone: values.phone.trim(),
        email: values.email.trim(),
        address: values.address.trim(),
        notes: values.notes.trim(),
      };

      if (customerId === null) {
        await createCustomer(payload);
      } else {
        await updateCustomer(customerId, payload);
      }

      navigate("/customers", {
        state: {
          notice: isEdit
            ? "Cliente actualizado correctamente."
            : "Cliente registrado correctamente.",
        },
      });
    } catch (error) {
      const serverErrors = getFieldErrors(error);
      if (Object.keys(serverErrors).length > 0) {
        setErrors(serverErrors);
      } else {
        setFormError(getErrorMessage(error));
      }
      setSaving(false);
    }
  }

  return (
    <form
      onSubmit={handleSubmit}
      noValidate
      className={`${cardClass} space-y-3 p-4`}
    >
      {formError && <Alert variant="error">{formError}</Alert>}

      <div className="grid gap-3 sm:grid-cols-2">
        <FormField
          label="Tipo de documento"
          htmlFor="document_type"
          error={errors.document_type}
          required
        >
          <select
            id="document_type"
            value={values.document_type}
            onChange={(event) =>
              update("document_type", event.target.value as DocumentType)
            }
            className={fieldClass(Boolean(errors.document_type))}
          >
            {DOCUMENT_TYPES.map((type) => (
              <option key={type.value} value={type.value}>
                {type.label}
              </option>
            ))}
          </select>
        </FormField>

        <FormField
          label="Número de documento"
          htmlFor="document_number"
          error={errors.document_number}
          required
        >
          <input
            id="document_number"
            maxLength={20}
            value={values.document_number}
            onChange={(event) => update("document_number", event.target.value)}
            className={fieldClass(Boolean(errors.document_number))}
            aria-invalid={Boolean(errors.document_number)}
          />
        </FormField>
      </div>

      <FormField
        label="Nombre o razón social"
        htmlFor="name"
        error={errors.name}
        required
      >
        <input
          id="name"
          value={values.name}
          onChange={(event) => update("name", event.target.value)}
          className={fieldClass(Boolean(errors.name))}
          aria-invalid={Boolean(errors.name)}
        />
      </FormField>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormField
          label="Persona de contacto"
          htmlFor="contact_name"
          error={errors.contact_name}
        >
          <input
            id="contact_name"
            value={values.contact_name}
            onChange={(event) => update("contact_name", event.target.value)}
            className={fieldClass(Boolean(errors.contact_name))}
          />
        </FormField>

        <FormField
          label="Teléfono"
          htmlFor="phone"
          error={errors.phone}
          required
        >
          <input
            id="phone"
            value={values.phone}
            onChange={(event) => update("phone", event.target.value)}
            className={fieldClass(Boolean(errors.phone))}
            aria-invalid={Boolean(errors.phone)}
          />
        </FormField>
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormField
          label="Correo electrónico"
          htmlFor="email"
          error={errors.email}
        >
          <input
            id="email"
            type="email"
            value={values.email}
            onChange={(event) => update("email", event.target.value)}
            className={fieldClass(Boolean(errors.email))}
            aria-invalid={Boolean(errors.email)}
          />
        </FormField>

        <FormField label="Dirección" htmlFor="address" error={errors.address}>
          <input
            id="address"
            value={values.address}
            onChange={(event) => update("address", event.target.value)}
            className={fieldClass(Boolean(errors.address))}
          />
        </FormField>
      </div>

      <FormField label="Notas" htmlFor="notes" error={errors.notes}>
        <textarea
          id="notes"
          rows={3}
          value={values.notes}
          onChange={(event) => update("notes", event.target.value)}
          className={fieldClass(Boolean(errors.notes))}
        />
      </FormField>

      <div className="flex justify-end gap-2 pt-2">
        <Button
          variant="secondary"
          onClick={() => navigate("/customers")}
          disabled={saving}
        >
          Cancelar
        </Button>
        <Button type="submit" loading={saving}>
          {isEdit ? "Guardar cambios" : "Registrar cliente"}
        </Button>
      </div>
    </form>
  );
}

function CreateCustomer() {
  return (
    <div>
      <PageHeader
        title="Nuevo cliente"
        breadcrumb={[
          { label: "Inicio", to: "/" },
          { label: "Clientes", to: "/customers" },
          { label: "Nuevo" },
        ]}
      />
      <CustomerForm customerId={null} initial={EMPTY} />
    </div>
  );
}

function EditCustomer({ id }: { id: number }) {
  const { data, loading, error } = useResource(getCustomer, id);

  if (!Number.isInteger(id)) {
    return <NotFoundPage />;
  }

  return (
    <div>
      <PageHeader
        title="Editar cliente"
        breadcrumb={[
          { label: "Inicio", to: "/" },
          { label: "Clientes", to: "/customers" },
          { label: "Editar" },
        ]}
      />
      {loading && <p className="text-sm text-slate-500">Cargando cliente...</p>}
      {error && <Alert variant="error">{error}</Alert>}
      {data && (
        <CustomerForm
          key={data.id}
          customerId={data.id}
          initial={{
            document_type: data.document_type,
            document_number: data.document_number,
            name: data.name,
            contact_name: data.contact_name ?? "",
            phone: data.phone,
            email: data.email ?? "",
            address: data.address ?? "",
            notes: data.notes ?? "",
          }}
        />
      )}
    </div>
  );
}

export function CustomerFormPage() {
  const { id } = useParams();

  return id === undefined ? (
    <CreateCustomer />
  ) : (
    <EditCustomer id={Number(id)} />
  );
}
