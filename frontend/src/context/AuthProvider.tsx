import { isAxiosError } from "axios";
import {
  useCallback,
  useEffect,
  useMemo,
  useState,
  type ReactNode,
} from "react";
import { api } from "../services/api";
import {
  getMe,
  login as loginRequest,
  logout as logoutRequest,
} from "../services/authService";
import type { AuthStatus, LoginPayload, User } from "../types/auth";
import { AuthContext, type AuthContextValue } from "./auth-context";

interface AuthState {
  status: AuthStatus;
  user: User | null;
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const [state, setState] = useState<AuthState>({
    status: "loading",
    user: null,
  });

  // Restaura la sesión al cargar la aplicación.
  useEffect(() => {
    let cancelled = false;

    getMe()
      .then((user) => {
        if (!cancelled) {
          setState({ status: "authenticated", user });
        }
      })
      .catch(() => {
        if (!cancelled) {
          setState({ status: "unauthenticated", user: null });
        }
      });

    return () => {
      cancelled = true;
    };
  }, []);

  // Si la API responde 401 en cualquier petición privada, se cierra la sesión local.
  useEffect(() => {
    const id = api.interceptors.response.use(
      (response) => response,
      (error: unknown) => {
        if (isAxiosError(error) && error.response?.status === 401) {
          const url = error.config?.url ?? "";
          if (!url.includes("/auth/login") && !url.includes("/auth/me")) {
            setState({ status: "unauthenticated", user: null });
          }
        }
        return Promise.reject(error);
      },
    );

    return () => {
      api.interceptors.response.eject(id);
    };
  }, []);

  const login = useCallback(async (payload: LoginPayload) => {
    const user = await loginRequest(payload);
    setState({ status: "authenticated", user });
  }, []);

  const logout = useCallback(async () => {
    try {
      await logoutRequest();
    } finally {
      setState({ status: "unauthenticated", user: null });
    }
  }, []);

  const value = useMemo<AuthContextValue>(
    () => ({ user: state.user, status: state.status, login, logout }),
    [state, login, logout],
  );

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}
