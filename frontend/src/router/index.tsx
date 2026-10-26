import { createBrowserRouter } from "react-router";
import { AdminLayout } from "../layouts/AdminLayout";
import { LoginPage } from "../pages/auth/LoginPage";
import { AuditLogsPage } from "../pages/audit/AuditLogsPage";
import { CategoriesPage } from "../pages/categories/CategoriesPage";
import { CustomerDetailPage } from "../pages/customers/CustomerDetailPage";
import { CustomerFormPage } from "../pages/customers/CustomerFormPage";
import { CustomersPage } from "../pages/customers/CustomersPage";
import { HomePage } from "../pages/HomePage";
import { NotFoundPage } from "../pages/NotFoundPage";
import { UserFormPage } from "../pages/users/UserFormPage";
import { UsersPage } from "../pages/users/UsersPage";
import {
  ADMIN_ONLY,
  CUSTOMER_ROLES,
  INTERNAL_ROLES,
} from "../utils/permissions";
import { ProtectedRoute } from "./ProtectedRoute";

export const router = createBrowserRouter([
  { path: "/login", element: <LoginPage /> },
  {
    element: <ProtectedRoute />,
    children: [
      {
        element: <AdminLayout />,
        children: [
          { index: true, element: <HomePage /> },
          {
            element: <ProtectedRoute roles={ADMIN_ONLY} />,
            children: [
              { path: "users", element: <UsersPage /> },
              { path: "users/new", element: <UserFormPage /> },
              { path: "users/:id/edit", element: <UserFormPage /> },
              { path: "audit-logs", element: <AuditLogsPage /> },
            ],
          },
          {
            element: <ProtectedRoute roles={CUSTOMER_ROLES} />,
            children: [
              { path: "customers", element: <CustomersPage /> },
              { path: "customers/new", element: <CustomerFormPage /> },
              { path: "customers/:id", element: <CustomerDetailPage /> },
              { path: "customers/:id/edit", element: <CustomerFormPage /> },
            ],
          },
          {
            element: <ProtectedRoute roles={INTERNAL_ROLES} />,
            children: [{ path: "categories", element: <CategoriesPage /> }],
          },
          { path: "*", element: <NotFoundPage /> },
        ],
      },
    ],
  },
]);
