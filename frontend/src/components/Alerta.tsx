import type { ReactNode } from "react";

type Variante = "exito" | "error" | "informacion";

interface PropiedadesAlerta {
  variante?: Variante;
  children: ReactNode;
  alCerrar?: () => void;
}

const estilos: Record<Variante, string> = {
  exito: "border-emerald-200 bg-emerald-50 text-emerald-800",
  error: "border-red-200 bg-red-50 text-red-800",
  informacion: "border-blue-200 bg-blue-50 text-blue-800",
};

export function Alerta({ variante = "informacion", children: hijos, alCerrar }: PropiedadesAlerta) {
  return (
    <div
      role={variante === "error" ? "alert" : "status"}
      className={`flex items-start justify-between gap-3 rounded border px-3 py-2 text-sm ${estilos[variante]}`}
    >
      <div>{hijos}</div>
      {alCerrar && (
        <button
          type="button"
          onClick={alCerrar}
          className="text-xs font-medium underline"
          aria-label="Cerrar mensaje"
        >
          Cerrar
        </button>
      )}
    </div>
  );
}
