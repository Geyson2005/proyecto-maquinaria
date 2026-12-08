import type { ButtonHTMLAttributes } from "react";

type Variante = "principal" | "secundario" | "peligro" | "transparente";
type Tamano = "sm" | "md";

interface PropiedadesBoton extends ButtonHTMLAttributes<HTMLButtonElement> {
  variante?: Variante;
  tamano?: Tamano;
  cargando?: boolean;
}

const variantes: Record<Variante, string> = {
  principal: "bg-blue-600 text-white hover:bg-blue-700",
  secundario:
    "border border-slate-300 bg-white text-slate-700 hover:bg-slate-50",
  peligro: "bg-red-600 text-white hover:bg-red-700",
  transparente: "text-slate-600 hover:bg-slate-100",
};

const tamanos: Record<Tamano, string> = {
  sm: "px-2 py-1 text-xs",
  md: "px-3 py-1.5 text-sm",
};

export function Boton({
  variante = "principal",
  tamano = "md",
  cargando = false,
  disabled: deshabilitado,
  type = "button",
  className = "",
  children: hijos,
  ...resto
}: PropiedadesBoton) {
  return (
    <button
      type={type}
      disabled={deshabilitado || cargando}
      className={`inline-flex items-center justify-center gap-1.5 rounded font-medium transition-colors disabled:cursor-not-allowed disabled:opacity-60 ${variantes[variante]} ${tamanos[tamano]} ${className}`}
      {...resto}
    >
      {cargando && (
        <span
          className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"
          aria-hidden="true"
        />
      )}
      {hijos}
    </button>
  );
}
