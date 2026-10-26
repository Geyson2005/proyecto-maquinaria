import { Navigate, Outlet, useLocation } from "react-router";
import { FullPageSpinner } from "../components/FullPageSpinner";
import { useAuth } from "../hooks/useAuth";
import { ForbiddenPage } from "../pages/ForbiddenPage";
import type { Role } from "../types/auth";

interface ProtectedRouteProps {
  roles?: Role[];
}

/**
 * Exige sesión y, opcionalmente, uno de los roles indicados.
 * Es una barrera visual: el backend valida siempre la autorización.
 */
export function ProtectedRoute({ roles }: ProtectedRouteProps) {
  const { status, user } = useAuth();
  const location = useLocation();

  if (status === "loading") {
    return <FullPageSpinner />;
  }

  if (user === null) {
    return (
      <Navigate
        to="/login"
        replace
        state={{ from: location.pathname + location.search }}
      />
    );
  }

  if (roles && !roles.includes(user.role)) {
    return <ForbiddenPage />;
  }

  return <Outlet />;
}
