import type { PaginationMeta } from "../types/api";
import { Button } from "./Button";

interface PaginationProps {
  meta: PaginationMeta;
  onPageChange: (page: number) => void;
  disabled?: boolean;
}

export function Pagination({
  meta,
  onPageChange,
  disabled = false,
}: PaginationProps) {
  if (meta.total === 0) {
    return null;
  }

  const from = (meta.current_page - 1) * meta.per_page + 1;
  const to = Math.min(meta.current_page * meta.per_page, meta.total);

  return (
    <div className="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-3 py-2 text-xs text-slate-600">
      <span>
        Mostrando {from}–{to} de {meta.total}
      </span>
      <div className="flex items-center gap-2">
        <Button
          size="sm"
          variant="secondary"
          disabled={disabled || meta.current_page <= 1}
          onClick={() => onPageChange(meta.current_page - 1)}
        >
          Anterior
        </Button>
        <span>
          Página {meta.current_page} de {meta.last_page}
        </span>
        <Button
          size="sm"
          variant="secondary"
          disabled={disabled || meta.current_page >= meta.last_page}
          onClick={() => onPageChange(meta.current_page + 1)}
        >
          Siguiente
        </Button>
      </div>
    </div>
  );
}
