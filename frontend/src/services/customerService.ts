import type { Paginated } from "../types/api";
import type {
  Customer,
  CustomerListParams,
  CustomerPayload,
  RentalListParams,
  RentalSummary,
} from "../types/customers";
import { cleanParams } from "../utils/http";
import { api } from "./api";

export async function listCustomers(
  params: CustomerListParams,
): Promise<Paginated<Customer>> {
  const { data } = await api.get<Paginated<Customer>>("/v1/customers", {
    params: cleanParams(params),
  });
  return data;
}

export async function getCustomer(id: number): Promise<Customer> {
  const { data } = await api.get<{ data: Customer }>(`/v1/customers/${id}`);
  return data.data;
}

export async function createCustomer(
  payload: CustomerPayload,
): Promise<Customer> {
  const { data } = await api.post<{ data: Customer }>("/v1/customers", payload);
  return data.data;
}

export async function updateCustomer(
  id: number,
  payload: CustomerPayload,
): Promise<Customer> {
  const { data } = await api.put<{ data: Customer }>(
    `/v1/customers/${id}`,
    payload,
  );
  return data.data;
}

export async function setCustomerActive(
  id: number,
  active: boolean,
): Promise<Customer> {
  const action = active ? "activate" : "deactivate";
  const { data } = await api.patch<{ data: Customer }>(
    `/v1/customers/${id}/${action}`,
  );
  return data.data;
}

export async function listCustomerRentals(
  params: RentalListParams,
): Promise<Paginated<RentalSummary>> {
  const { customerId, ...query } = params;
  const { data } = await api.get<Paginated<RentalSummary>>(
    `/v1/customers/${customerId}/rentals`,
    {
      params: cleanParams(query),
    },
  );
  return data;
}
