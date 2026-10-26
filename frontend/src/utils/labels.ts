import type { DocumentType } from "../types/customers";

export const DOCUMENT_TYPES: { value: DocumentType; label: string }[] = [
  { value: "dni", label: "DNI" },
  { value: "ruc", label: "RUC" },
  { value: "ce", label: "Carné de extranjería" },
  { value: "passport", label: "Pasaporte" },
];
