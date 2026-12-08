interface PestanaDetalle {
  id: string;
  etiqueta: string;
}

interface PropiedadesPestanas {
  detalles: PestanaDetalle[];
  activo: string;
  alCambiar: (id: string) => void;
}

export function Pestanas({ detalles, activo, alCambiar }: PropiedadesPestanas) {
  return (
    <div
      role="tablist"
      className="flex flex-wrap gap-1 border-b border-slate-200"
    >
      {detalles.map((detalle) => (
        <button
          key={detalle.id}
          type="button"
          role="tab"
          aria-selected={detalle.id === activo}
          onClick={() => alCambiar(detalle.id)}
          className={`-mb-px border-b-2 px-3 py-2 text-sm font-medium ${
            detalle.id === activo
              ? "border-blue-600 text-blue-700"
              : "border-transparent text-slate-600 hover:text-slate-900"
          }`}
        >
          {detalle.etiqueta}
        </button>
      ))}
    </div>
  );
}
