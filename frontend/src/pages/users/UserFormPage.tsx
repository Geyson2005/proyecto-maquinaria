import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { FormField } from "../../components/FormField";
import { PageHeader } from "../../components/PageHeader";
import { useResource } from "../../hooks/useResource";
import { createUser, getUser, updateUser } from "../../services/userService";
import type { InternalRole } from "../../types/auth";
import type { UserFormValues } from "../../types/users";
import { getErrorMessage, getFieldErrors } from "../../utils/errors";
import { INTERNAL_ROLES, ROLE_LABELS } from "../../utils/permissions";
import { cardClass, fieldClass } from "../../utils/styles";
import { validateUserForm, type FieldErrors } from "../../utils/validators";
import { NotFoundPage } from "../NotFoundPage";

const EMPTY: UserFormValues = {
  name: "",
  email: "",
  role: "rental_manager",
  password: "",
};

interface UserFormProps {
  initial: UserFormValues;
  userId: number | null;
}

function UserForm({ initial, userId }: UserFormProps) {
  const navigate = useNavigate();
  const [values, setValues] = useState<UserFormValues>(initial);
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const isEdit = userId !== null;

  function update<K extends keyof UserFormValues>(
    key: K,
    value: UserFormValues[K],
  ) {
    setValues((current) => ({ ...current, [key]: value }));
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormError(null);

    const validation = validateUserForm(values, isEdit);
    setErrors(validation);
    if (Object.keys(validation).length > 0) {
      return;
    }

    setSaving(true);
    try {
      const base = {
        name: values.name.trim(),
        email: values.email.trim(),
        role: values.role,
      };

      if (userId === null) {
        await createUser({ ...base, password: values.password });
      } else {
        await updateUser(userId, base);
      }

      navigate("/users", {
        state: {
          notice: isEdit
            ? "Usuario actualizado correctamente."
            : "Usuario creado correctamente.",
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
      className={`${cardClass} max-w-xl space-y-3 p-4`}
    >
      {formError && <Alert variant="error">{formError}</Alert>}

      <FormField
        label="Nombre completo"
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

      <FormField
        label="Correo electrónico"
        htmlFor="email"
        error={errors.email}
        required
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

      <FormField label="Rol" htmlFor="role" error={errors.role} required>
        <select
          id="role"
          value={values.role}
          onChange={(event) =>
            update("role", event.target.value as InternalRole)
          }
          className={fieldClass(Boolean(errors.role))}
        >
          {INTERNAL_ROLES.map((role) => (
            <option key={role} value={role}>
              {ROLE_LABELS[role]}
            </option>
          ))}
        </select>
      </FormField>

      {!isEdit && (
        <FormField
          label="Contraseña"
          htmlFor="password"
          error={errors.password}
          hint="Mínimo 8 caracteres, con letras y números."
          required
        >
          <input
            id="password"
            type="password"
            autoComplete="new-password"
            value={values.password}
            onChange={(event) => update("password", event.target.value)}
            className={fieldClass(Boolean(errors.password))}
            aria-invalid={Boolean(errors.password)}
          />
        </FormField>
      )}

      <div className="flex justify-end gap-2 pt-2">
        <Button
          variant="secondary"
          onClick={() => navigate("/users")}
          disabled={saving}
        >
          Cancelar
        </Button>
        <Button type="submit" loading={saving}>
          {isEdit ? "Guardar cambios" : "Crear usuario"}
        </Button>
      </div>
    </form>
  );
}

function CreateUser() {
  return (
    <div>
      <PageHeader
        title="Nuevo usuario"
        breadcrumb={[
          { label: "Inicio", to: "/" },
          { label: "Usuarios", to: "/users" },
          { label: "Nuevo" },
        ]}
      />
      <UserForm userId={null} initial={EMPTY} />
    </div>
  );
}

function EditUser({ id }: { id: number }) {
  const { data, loading, error } = useResource(getUser, id);

  if (!Number.isInteger(id)) {
    return <NotFoundPage />;
  }

  return (
    <div>
      <PageHeader
        title="Editar usuario"
        breadcrumb={[
          { label: "Inicio", to: "/" },
          { label: "Usuarios", to: "/users" },
          { label: "Editar" },
        ]}
      />
      {loading && <p className="text-sm text-slate-500">Cargando usuario...</p>}
      {error && <Alert variant="error">{error}</Alert>}
      {data && (
        <UserForm
          key={data.id}
          userId={data.id}
          initial={{
            name: data.name,
            email: data.email,
            role: data.role === "assistant" ? "rental_manager" : data.role,
            password: "",
          }}
        />
      )}
    </div>
  );
}

export function UserFormPage() {
  const { id } = useParams();

  return id === undefined ? <CreateUser /> : <EditUser id={Number(id)} />;
}
