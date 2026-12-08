import type { ReactNode } from "react";

type Variante = "exito" | "error" | "neutral";

interface PropiedadesEstadoInsignia {
  variante: Variante;
  children: ReactNode;
}

const estilos: Record<Variante, string> = {
  exito: "bg-emerald-100 text-emerald-800",
  error: "bg-red-100 text-red-800",
  neutral: "bg-slate-100 text-slate-700",
};

export function EstadoInsignia({ variante, children: hijos }: PropiedadesEstadoInsignia) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${estilos[variante]}`}
    >
      {hijos}
    </span>
  );
}
