import type { DocumentoTipo } from "../types/clientes";

export const TIPOS_DOCUMENTO: { valor: DocumentoTipo; etiqueta: string }[] = [
  { valor: "dni", etiqueta: "DNI" },
  { valor: "ruc", etiqueta: "RUC" },
  { valor: "ce", etiqueta: "Carné de extranjería" },
  { valor: "pasaporte", etiqueta: "Pasaporte" },
];
