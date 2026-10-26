import { Link } from "react-router";

export function ForbiddenPage() {
  return (
    <section className="rounded-lg border border-slate-200 bg-white p-6 text-center shadow-sm">
      <p className="text-4xl font-bold text-slate-300">403</p>
      <h1 className="mt-2 text-lg font-semibold text-slate-900">
        Acceso denegado
      </h1>
      <p className="mt-1 text-sm text-slate-600">
        No tiene permisos para ver esta sección.
      </p>
      <Link
        to="/"
        className="mt-4 inline-block rounded bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700"
      >
        Volver al inicio
      </Link>
    </section>
  );
}
