import type { ActiveFilter, ListParams } from "./api";

export type DocumentType = "dni" | "ruc" | "ce" | "passport";

export interface Customer {
  id: number;
  document_type: DocumentType;
  document_type_label: string;
  document_number: string;
  name: string;
  contact_name: string | null;
  phone: string;
  email: string | null;
  address: string | null;
  notes: string | null;
  is_active: boolean;
  created_by: number;
  updated_by: number | null;
  created_at: string;
  updated_at: string;
}

export interface CustomerPayload {
  document_type: DocumentType;
  document_number: string;
  name: string;
  contact_name: string;
  phone: string;
  email: string;
  address: string;
  notes: string;
}

export interface CustomerListParams extends ListParams {
  is_active?: ActiveFilter;
  document_type?: DocumentType | "";
}

/** Resumen de alquiler. La estructura definitiva se completa en el Sprint 4. */
export interface RentalSummary {
  id: number;
  code: string;
  start_date: string;
  expected_return_date: string;
  status: string;
}

export interface RentalListParams {
  customerId: number;
  page?: number;
  per_page?: number;
}
