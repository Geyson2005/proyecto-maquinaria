import type { Paginated } from "../types/api";
import type { User } from "../types/auth";
import type {
  UserCreatePayload,
  UserListParams,
  UserUpdatePayload,
} from "../types/users";
import { cleanParams } from "../utils/http";
import { api } from "./api";

export async function listUsers(
  params: UserListParams,
): Promise<Paginated<User>> {
  const { data } = await api.get<Paginated<User>>("/v1/users", {
    params: cleanParams(params),
  });
  return data;
}

export async function getUser(id: number): Promise<User> {
  const { data } = await api.get<{ data: User }>(`/v1/users/${id}`);
  return data.data;
}

export async function createUser(payload: UserCreatePayload): Promise<User> {
  const { data } = await api.post<{ data: User }>("/v1/users", payload);
  return data.data;
}

export async function updateUser(
  id: number,
  payload: UserUpdatePayload,
): Promise<User> {
  const { data } = await api.put<{ data: User }>(`/v1/users/${id}`, payload);
  return data.data;
}

export async function setUserActive(
  id: number,
  active: boolean,
): Promise<User> {
  const action = active ? "activate" : "deactivate";
  const { data } = await api.patch<{ data: User }>(`/v1/users/${id}/${action}`);
  return data.data;
}
