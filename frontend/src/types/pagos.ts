import type { ListaParametros } from "./api";
import type { Alquiler } from "./alquilerOperaciones";

export type MetodoPago =
  | "efectivo"
  | "transferencia"
  | "deposito"
  | "tarjeta"
  | "billetera_digital"
  | "otro";
export type EstadoPago = "vigente" | "anulado";
export type EstadoCobranza = "sin_pagos" | "parcial" | "pagado";

export interface Pago {
  id: number;
  codigo: string;
  alquiler_id: number;
  alquiler?: {
    id: number;
    codigo: string;
    monto_total: string;
    cliente: { id: number; nombre: string } | null;
  };
  monto: string;
  metodo: MetodoPago;
  etiqueta_metodo: string;
  fecha_pago: string;
  referencia: string | null;
  notas: string | null;
  estado: EstadoPago;
  etiqueta_estado: string;
  anulado_en: string | null;
  motivo_anulacion: string | null;
  anulador?: { id: number; nombre: string } | null;
  creador?: { id: number; nombre: string };
  created_at: string;
}

export interface DetallePagoAlquiler {
  id: number;
  codigo: string;
  monto: string;
  metodo: MetodoPago;
  etiqueta_metodo: string;
  fecha_pago: string;
  referencia: string | null;
  estado: EstadoPago;
  etiqueta_estado: string;
  motivo_anulacion: string | null;
  creador: { id: number; nombre: string } | null;
}

export interface ResumenPagosAlquiler {
  monto_total: string;
  total_pagado: string;
  saldo: string;
  estado_cobranza: EstadoCobranza;
  etiqueta_cobranza: string;
}

export interface CamposPagosAlquiler {
  total_pagado: string;
  saldo: string;
  estado_cobranza: EstadoCobranza;
  etiqueta_cobranza: string;
  pagos: DetallePagoAlquiler[];
}

export type AlquilerConPagos = Alquiler & Partial<CamposPagosAlquiler>;

export interface ResultadoPago {
  pago: Pago;
  resumen: ResumenPagosAlquiler;
}

export interface ParametrosListaPagos extends ListaParametros {
  alquiler_id?: string;
  cliente_id?: string;
  metodo?: MetodoPago | "";
  estado?: EstadoPago | "";
  desde?: string;
  hasta?: string;
}

export interface ValoresFormularioPago {
  monto: string;
  metodo: MetodoPago | "";
  fecha_pago: string;
  referencia: string;
  notas: string;
}

export interface DatosPago {
  monto: number;
  metodo: MetodoPago;
  fecha_pago: string;
  referencia: string | null;
  notas: string | null;
}
