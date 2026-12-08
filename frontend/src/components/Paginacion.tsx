import type { PaginacionMeta } from "../types/api";
import { Boton } from "./Boton";

interface PropiedadesPaginacion {
  meta: PaginacionMeta;
  alPaginaCambiar: (pagina: number) => void;
  disabled?: boolean;
}

export function Paginacion({
  meta: metadatos,
  alPaginaCambiar,
  disabled: deshabilitado = false,
}: PropiedadesPaginacion) {
  if (metadatos.total === 0) {
    return null;
  }

  const desde = (metadatos.current_page - 1) * metadatos.per_page + 1;
  const hasta = Math.min(metadatos.current_page * metadatos.per_page, metadatos.total);

  return (
    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-3 py-2 text-xs text-slate-600">
      <span>
        Mostrando {desde}–{hasta} de {metadatos.total}
      </span>
      <div className="flex items-center gap-2">
        <Boton
          tamano="sm"
          variante="secundario"
          disabled={deshabilitado || metadatos.current_page <= 1}
          onClick={() => alPaginaCambiar(metadatos.current_page - 1)}
        >
          Anterior
        </Boton>
        <span>
          Página {metadatos.current_page} de {metadatos.last_page}
        </span>
        <Boton
          tamano="sm"
          variante="secundario"
          disabled={deshabilitado || metadatos.current_page >= metadatos.last_page}
          onClick={() => alPaginaCambiar(metadatos.current_page + 1)}
        >
          Siguiente
        </Boton>
      </div>
    </div>
  );
}
