import type {
  EstadoCobranza,
  MetodoPago,
  EstadoPago,
  CamposPagosAlquiler,
} from "../types/pagos";

export const ETIQUETAS_METODO_PAGO: Record<MetodoPago, string> = {
  efectivo: "Efectivo",
  transferencia: "Transferencia",
  deposito: "Depósito",
  tarjeta: "Tarjeta",
  billetera_digital: "Yape/Plin",
  otro: "Otro",
};

export const OPCIONES_METODO_PAGO = (
  Object.keys(ETIQUETAS_METODO_PAGO) as MetodoPago[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_METODO_PAGO[valor],
}));

export const ETIQUETAS_ESTADO_PAGO: Record<EstadoPago, string> = {
  vigente: "Vigente",
  anulado: "Anulado",
};

export const OPCIONES_ESTADO_PAGO = (
  Object.keys(ETIQUETAS_ESTADO_PAGO) as EstadoPago[]
).map((valor) => ({
  value: valor,
  etiqueta: ETIQUETAS_ESTADO_PAGO[valor],
}));

export const ETIQUETAS_COBRANZA: Record<EstadoCobranza, string> = {
  sin_pagos: "Sin pagos",
  parcial: "Pago parcial",
  pagado: "Pagado",
};

export const ESTILOS_COBRANZA: Record<EstadoCobranza, string> = {
  sin_pagos: "bg-red-100 text-red-800",
  parcial: "bg-amber-100 text-amber-800",
  pagado: "bg-emerald-100 text-emerald-800",
};

export function metodoRequiereReferencia(metodo: MetodoPago | ""): boolean {
  return metodo === "transferencia" || metodo === "deposito";
}

export function aCentimos(entrada: string): number {
  const texto = entrada.trim().replace(",", ".");

  return texto === "" ? Number.NaN : Math.round(Number(texto) * 100);
}

export function tieneSaldo(alquiler: {
  estado: string;
  saldo?: CamposPagosAlquiler["saldo"];
}): boolean {
  return alquiler.estado !== "cancelado" && Number(alquiler.saldo ?? 0) > 0;
}
