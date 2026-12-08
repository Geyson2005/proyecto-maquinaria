import { useEffect, type ReactNode } from "react";

interface PropiedadesModal {
  titulo: string;
  alCerrar: () => void;
  children: ReactNode;
  pie?: ReactNode;
}

export function Modal({ titulo, alCerrar, children: hijos, pie }: PropiedadesModal) {
  useEffect(() => {
    function manejarClave(evento: KeyboardEvent) {
      if (evento.key === "Escape") {
        alCerrar();
      }
    }

    document.addEventListener("keydown", manejarClave);

    return () => document.removeEventListener("keydown", manejarClave);
  }, [alCerrar]);

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4"
      role="dialog"
      aria-modal="true"
      aria-label={titulo}
    >
      <div className="w-full max-w-md rounded-lg bg-white shadow-xl">
        <div className="border-b border-slate-200 px-4 py-3">
          <h2 className="text-sm font-semibold text-slate-900">{titulo}</h2>
        </div>
        <div className="px-4 py-4 text-sm text-slate-700">{hijos}</div>
        {pie && (
          <div className="flex justify-end gap-2 border-t border-slate-200 px-4 py-3">
            {pie}
          </div>
        )}
      </div>
    </div>
  );
}
