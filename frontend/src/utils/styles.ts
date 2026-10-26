const fieldBase =
  "block w-full rounded border bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1 disabled:bg-slate-100";

export function fieldClass(hasError: boolean): string {
  return hasError
    ? `${fieldBase} border-red-500 focus:border-red-500 focus:ring-red-500`
    : `${fieldBase} border-slate-300 focus:border-blue-500 focus:ring-blue-500`;
}

export const cardClass =
  "rounded-lg border border-slate-200 bg-white shadow-sm";
export const thClass =
  "px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-500";
export const tdClass = "px-3 py-2 align-middle text-slate-700";
export const linkButtonClass =
  "inline-flex items-center justify-center rounded bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700";
export const linkSmallClass =
  "inline-flex items-center justify-center rounded border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50";
