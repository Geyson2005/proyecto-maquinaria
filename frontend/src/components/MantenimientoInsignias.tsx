import type { EstadoMantenimiento } from "../types/mantenimiento";
import type { EstadoCobranza, EstadoPago } from "../types/pagos";
import {
  ETIQUETAS_ESTADO_MANTENIMIENTO,
  ESTILOS_ESTADO_MANTENIMIENTO,
} from "../utils/mantenimientoEstado";
import {
  ETIQUETAS_COBRANZA,
  ESTILOS_COBRANZA,
  ETIQUETAS_ESTADO_PAGO,
} from "../utils/pagoEstado";

const BASE =
  "inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium";

export function MantenimientoEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: EstadoMantenimiento;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_ESTADO_MANTENIMIENTO[estado]}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_MANTENIMIENTO[estado]}
    </span>
  );
}

export function CobranzaInsignia({
  estado,
  etiqueta,
}: {
  estado: EstadoCobranza;
  etiqueta?: string;
}) {
  return (
    <span className={`${BASE} ${ESTILOS_COBRANZA[estado]}`}>
      {etiqueta ?? ETIQUETAS_COBRANZA[estado]}
    </span>
  );
}

export function PagoEstadoInsignia({
  estado,
  etiqueta,
}: {
  estado: EstadoPago;
  etiqueta?: string;
}) {
  const estilo =
    estado === "vigente"
      ? "bg-emerald-100 text-emerald-800"
      : "bg-slate-200 text-slate-600";

  return (
    <span className={`${BASE} ${estilo}`}>
      {etiqueta ?? ETIQUETAS_ESTADO_PAGO[estado]}
    </span>
  );
}
