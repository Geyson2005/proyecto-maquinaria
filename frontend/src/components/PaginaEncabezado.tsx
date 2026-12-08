import type { ReactNode } from "react";
import { Link } from "react-router";

interface TramoNavegacion {
  etiqueta: string;
  to?: string;
}

interface PropiedadesPaginaEncabezado {
  titulo: string;
  rutaNavegacion?: TramoNavegacion[];
  acciones?: ReactNode;
}

export function PaginaEncabezado({ titulo, rutaNavegacion, acciones }: PropiedadesPaginaEncabezado) {
  return (
    <div className="mb-4 flex flex-wrap items-end justify-between gap-2">
      <div>
        {rutaNavegacion && rutaNavegacion.length > 0 && (
          <nav
            aria-label="Ruta de navegación"
            className="mb-1 text-xs text-slate-500"
          >
            {rutaNavegacion.map((tramo, indice) => (
              <span key={`${tramo.etiqueta}-${indice}`}>
                {indice > 0 && <span className="mx-1">/</span>}
                {tramo.to ? (
                  <Link
                    to={tramo.to}
                    className="hover:text-blue-700 hover:underline"
                  >
                    {tramo.etiqueta}
                  </Link>
                ) : (
                  tramo.etiqueta
                )}
              </span>
            ))}
          </nav>
        )}
        <h1 className="text-lg font-semibold text-slate-900">{titulo}</h1>
      </div>
      {acciones && <div className="flex items-center gap-2">{acciones}</div>}
    </div>
  );
}
