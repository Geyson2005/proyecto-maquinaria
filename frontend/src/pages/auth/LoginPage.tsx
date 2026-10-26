import { useState, type FormEvent } from "react";
import { Navigate, useLocation } from "react-router";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { FormField } from "../../components/FormField";
import { FullPageSpinner } from "../../components/FullPageSpinner";
import { useAuth } from "../../hooks/useAuth";
import { getErrorMessage } from "../../utils/errors";
import { fieldClass } from "../../utils/styles";
import { validateLogin, type FieldErrors } from "../../utils/validators";

export function LoginPage() {
  const { user, status, login } = useAuth();
  const location = useLocation();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);

  const from = (location.state as { from?: string } | null)?.from ?? "/";

  if (status === "loading") {
    return <FullPageSpinner />;
  }

  if (user !== null) {
    return <Navigate to={from} replace />;
  }

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormError(null);

    const validation = validateLogin(email, password);
    setErrors(validation);
    if (Object.keys(validation).length > 0) {
      return;
    }

    setSubmitting(true);
    try {
      await login({ email: email.trim(), password });
    } catch (error) {
      setFormError(getErrorMessage(error));
      setSubmitting(false);
    }
  }

  return (
    <div className="flex min-h-screen items-center justify-center bg-slate-100 px-4">
      <div className="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
        <h1 className="text-lg font-semibold text-slate-900">
          Sistema de Maquinaria
        </h1>
        <p className="mb-4 text-sm text-slate-500">
          Inicie sesión para continuar
        </p>

        {formError && (
          <div className="mb-3">
            <Alert variant="error">{formError}</Alert>
          </div>
        )}

        <form onSubmit={handleSubmit} noValidate className="space-y-3">
          <FormField
            label="Correo electrónico"
            htmlFor="email"
            error={errors.email}
            required
          >
            <input
              id="email"
              type="email"
              autoComplete="username"
              value={email}
              onChange={(event) => setEmail(event.target.value)}
              className={fieldClass(Boolean(errors.email))}
              aria-invalid={Boolean(errors.email)}
            />
          </FormField>

          <FormField
            label="Contraseña"
            htmlFor="password"
            error={errors.password}
            required
          >
            <input
              id="password"
              type="password"
              autoComplete="current-password"
              value={password}
              onChange={(event) => setPassword(event.target.value)}
              className={fieldClass(Boolean(errors.password))}
              aria-invalid={Boolean(errors.password)}
            />
          </FormField>

          <Button type="submit" loading={submitting} className="w-full">
            Ingresar
          </Button>
        </form>
      </div>
    </div>
  );
}
