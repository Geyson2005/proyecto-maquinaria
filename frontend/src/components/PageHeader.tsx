import type { ReactNode } from "react";
import { Link } from "react-router";

interface Crumb {
  label: string;
  to?: string;
}

interface PageHeaderProps {
  title: string;
  breadcrumb?: Crumb[];
  actions?: ReactNode;
}

export function PageHeader({ title, breadcrumb, actions }: PageHeaderProps) {
  return (
    <div className="mb-4 flex flex-wrap items-end justify-between gap-2">
      <div>
        {breadcrumb && breadcrumb.length > 0 && (
          <nav
            aria-label="Ruta de navegación"
            className="mb-1 text-xs text-slate-500"
          >
            {breadcrumb.map((crumb, index) => (
              <span key={`${crumb.label}-${index}`}>
                {index > 0 && <span className="mx-1">/</span>}
                {crumb.to ? (
                  <Link
                    to={crumb.to}
                    className="hover:text-blue-700 hover:underline"
                  >
                    {crumb.label}
                  </Link>
                ) : (
                  crumb.label
                )}
              </span>
            ))}
          </nav>
        )}
        <h1 className="text-lg font-semibold text-slate-900">{title}</h1>
      </div>
      {actions && <div className="flex items-center gap-2">{actions}</div>}
    </div>
  );
}
