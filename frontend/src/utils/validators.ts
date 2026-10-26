import type { CustomerPayload, DocumentType } from "../types/customers";
import type { UserFormValues } from "../types/users";

export type FieldErrors = Record<string, string>;

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function validateEmail(value: string, required = true): string | null {
  const email = value.trim();

  if (email === "") {
    return required ? "El correo electrónico es obligatorio." : null;
  }

  return EMAIL_PATTERN.test(email)
    ? null
    : "Ingrese un correo electrónico válido.";
}

export function validatePassword(value: string): string | null {
  if (value === "") {
    return "La contraseña es obligatoria.";
  }
  if (value.length < 8) {
    return "La contraseña debe tener al menos 8 caracteres.";
  }
  if (!/[A-Za-z]/.test(value)) {
    return "La contraseña debe contener al menos una letra.";
  }
  if (!/\d/.test(value)) {
    return "La contraseña debe contener al menos un número.";
  }

  return null;
}

const DOCUMENT_RULES: Record<
  DocumentType,
  { pattern: RegExp; message: string }
> = {
  dni: { pattern: /^\d{8}$/, message: "El DNI debe tener 8 dígitos." },
  ruc: { pattern: /^\d{11}$/, message: "El RUC debe tener 11 dígitos." },
  ce: {
    pattern: /^[A-Za-z0-9]{9,12}$/,
    message:
      "El carné de extranjería debe tener entre 9 y 12 caracteres alfanuméricos.",
  },
  passport: {
    pattern: /^[A-Za-z0-9]{6,12}$/,
    message: "El pasaporte debe tener entre 6 y 12 caracteres alfanuméricos.",
  },
};

export function validateDocument(
  type: DocumentType,
  number: string,
): string | null {
  const value = number.trim();

  if (value === "") {
    return "El número de documento es obligatorio.";
  }

  const rule = DOCUMENT_RULES[type];

  return rule.pattern.test(value) ? null : rule.message;
}

function lengthBetween(value: string, min: number, max: number): boolean {
  const length = value.trim().length;

  return length >= min && length <= max;
}

export function validateLogin(email: string, password: string): FieldErrors {
  const errors: FieldErrors = {};

  const emailError = validateEmail(email);
  if (emailError) {
    errors.email = emailError;
  }
  if (password === "") {
    errors.password = "La contraseña es obligatoria.";
  }

  return errors;
}

export function validateUserForm(
  values: UserFormValues,
  isEdit: boolean,
): FieldErrors {
  const errors: FieldErrors = {};

  if (!lengthBetween(values.name, 3, 100)) {
    errors.name = "El nombre debe tener entre 3 y 100 caracteres.";
  }

  const emailError = validateEmail(values.email);
  if (emailError) {
    errors.email = emailError;
  }

  if (!isEdit) {
    const passwordError = validatePassword(values.password);
    if (passwordError) {
      errors.password = passwordError;
    }
  }

  return errors;
}

export function validateCustomerForm(values: CustomerPayload): FieldErrors {
  const errors: FieldErrors = {};

  const documentError = validateDocument(
    values.document_type,
    values.document_number,
  );
  if (documentError) {
    errors.document_number = documentError;
  }
  if (!lengthBetween(values.name, 3, 150)) {
    errors.name = "El nombre debe tener entre 3 y 150 caracteres.";
  }
  if (values.phone.trim() === "") {
    errors.phone = "El teléfono es obligatorio.";
  }

  const emailError = validateEmail(values.email, false);
  if (emailError) {
    errors.email = emailError;
  }

  return errors;
}

export function validateCategoryForm(name: string): FieldErrors {
  const errors: FieldErrors = {};

  if (!lengthBetween(name, 3, 100)) {
    errors.name = "El nombre debe tener entre 3 y 100 caracteres.";
  }

  return errors;
}
