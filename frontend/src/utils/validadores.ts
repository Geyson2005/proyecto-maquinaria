import type { ClienteDatos, DocumentoTipo } from "../types/clientes";
import type { UsuarioFormularioValores } from "../types/usuarios";

export type CampoErrores = Record<string, string>;

const PATRON_CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

export function validarCorreo(valor: string, requerido = true): string | null {
  const correo = valor.trim();

  if (correo === "") {
    return requerido ? "El correo electrónico es obligatorio." : null;
  }

  return PATRON_CORREO.test(correo)
    ? null
    : "Ingrese un correo electrónico válido.";
}

export function validarContrasena(valor: string): string | null {
  if (valor === "") {
    return "La contraseña es obligatoria.";
  }
  if (valor.length < 8) {
    return "La contraseña debe tener al menos 8 caracteres.";
  }
  if (!/[A-Za-z]/.test(valor)) {
    return "La contraseña debe contener al menos una letra.";
  }
  if (!/\d/.test(valor)) {
    return "La contraseña debe contener al menos un número.";
  }

  return null;
}

const REGLAS_DOCUMENTO: Record<
  DocumentoTipo,
  { pattern: RegExp; message: string }
> = {
  dni: { pattern: /^\d{8}$/, message: "El DNI debe tener 8 dígitos." },
  ruc: { pattern: /^\d{11}$/, message: "El RUC debe tener 11 dígitos." },
  ce: {
    pattern: /^[A-Za-z0-9]{9,12}$/,
    message:
      "El carné de extranjería debe tener entre 9 y 12 caracteres alfanuméricos.",
  },
  pasaporte: {
    pattern: /^[A-Za-z0-9]{6,12}$/,
    message: "El pasaporte debe tener entre 6 y 12 caracteres alfanuméricos.",
  },
};

export function validarDocumento(
  tipo: DocumentoTipo,
  numero: string,
): string | null {
  const valor = numero.trim();

  if (valor === "") {
    return "El número de documento es obligatorio.";
  }

  const regla = REGLAS_DOCUMENTO[tipo];

  return regla.pattern.test(valor) ? null : regla.message;
}

function longitudEntre(valor: string, minimo: number, maximo: number): boolean {
  const longitud = valor.trim().length;

  return longitud >= minimo && longitud <= maximo;
}

export function validarInicioSesion(correo: string, contrasena: string): CampoErrores {
  const errores: CampoErrores = {};

  const correoError = validarCorreo(correo);
  if (correoError) {
    errores.email = correoError;
  }
  if (contrasena === "") {
    errores.password = "La contraseña es obligatoria.";
  }

  return errores;
}

export function validarUsuarioFormulario(
  valores: UsuarioFormularioValores,
  esEditar: boolean,
): CampoErrores {
  const errores: CampoErrores = {};

  if (!longitudEntre(valores.nombre, 3, 100)) {
    errores.nombre = "El nombre debe tener entre 3 y 100 caracteres.";
  }

  const correoError = validarCorreo(valores.email);
  if (correoError) {
    errores.email = correoError;
  }

  if (!esEditar) {
    const contrasenaError = validarContrasena(valores.password);
    if (contrasenaError) {
      errores.password = contrasenaError;
    }
  }

  return errores;
}

export function validarClienteFormulario(valores: ClienteDatos): CampoErrores {
  const errores: CampoErrores = {};

  const documentoError = validarDocumento(
    valores.tipo_documento,
    valores.numero_documento,
  );
  if (documentoError) {
    errores.numero_documento = documentoError;
  }
  if (!longitudEntre(valores.nombre, 3, 150)) {
    errores.nombre = "El nombre debe tener entre 3 y 150 caracteres.";
  }
  if (valores.telefono.trim() === "") {
    errores.telefono = "El teléfono es obligatorio.";
  }

  const correoError = validarCorreo(valores.email, false);
  if (correoError) {
    errores.email = correoError;
  }

  return errores;
}

export function validarCategoriaFormulario(nombre: string): CampoErrores {
  const errores: CampoErrores = {};

  if (!longitudEntre(nombre, 3, 100)) {
    errores.nombre = "El nombre debe tener entre 3 y 100 caracteres.";
  }

  return errores;
}
