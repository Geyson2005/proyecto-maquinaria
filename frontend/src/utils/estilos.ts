const campoBase =
  "block w-full rounded border bg-white px-2.5 py-1.5 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 focus:outline-none focus:ring-1 disabled:bg-slate-100";

export function campoClase(tieneError: boolean): string {
  return tieneError
    ? `${campoBase} border-red-500 focus:border-red-500 focus:ring-red-500`
    : `${campoBase} border-slate-300 focus:border-blue-500 focus:ring-blue-500`;
}

export const tarjetaClase =
  "rounded-lg border border-slate-200 bg-white shadow-sm";
export const claseEncabezado =
  "px-3 py-2 text-left text-xs font-semibold uppercase tracking-wide text-slate-500";
export const claseCelda = "px-3 py-2 align-middle text-slate-700";
export const enlaceBotonClase =
  "inline-flex items-center justify-center rounded bg-blue-600 px-3 py-1.5 text-sm font-medium text-white hover:bg-blue-700";
export const enlacePequenoClase =
  "inline-flex items-center justify-center rounded border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50";
