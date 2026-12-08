import type { ReactNode } from "react";

interface PropiedadesFormularioCampo {
  etiqueta: string;
  htmlFor: string;
  error?: string;
  required?: boolean;
  ayuda?: string;
  children: ReactNode;
}

export function FormularioCampo({
  etiqueta,
  htmlFor,
  error,
  required: requerido = false,
  ayuda,
  children: hijos,
}: PropiedadesFormularioCampo) {
  return (
    <div>
      <label
        htmlFor={htmlFor}
        className="mb-1 block text-sm font-medium text-slate-700"
      >
        {etiqueta}
        {requerido && <span className="text-red-600"> *</span>}
      </label>
      {hijos}
      {ayuda && !error && <p className="mt-1 text-xs text-slate-500">{ayuda}</p>}
      {error && (
        <p id={`${htmlFor}-error`} className="mt-1 text-xs text-red-600">
          {error}
        </p>
      )}
    </div>
  );
}
