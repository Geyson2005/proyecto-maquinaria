import type { ValoresFormularioPago } from "../types/pagos";
import { hoyISO } from "./fechas";
import { metodoRequiereReferencia, aCentimos } from "./pagoEstado";
import type { CampoErrores } from "./validadores";

const PATRON_FECHA = /^\d{4}-\d{2}-\d{2}$/;

export function validarPago(
  valores: ValoresFormularioPago,
  saldo: string,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};
  const centimos = aCentimos(valores.monto);

  if (valores.monto.trim() === "") {
    errores.monto = "Indique el importe.";
  } else if (!Number.isFinite(centimos) || centimos <= 0) {
    errores.monto = "El importe debe ser mayor que cero.";
  } else if (centimos > aCentimos(saldo)) {
    errores.monto = `El importe supera el saldo pendiente (${saldo}).`;
  }

  if (valores.metodo === "") {
    errores.metodo = "Seleccione el medio de pago.";
  }

  if (!PATRON_FECHA.test(valores.fecha_pago)) {
    errores.fecha_pago = "Indique la fecha del pago.";
  } else if (valores.fecha_pago > hoy) {
    errores.fecha_pago = "La fecha del pago no puede ser futura.";
  }

  if (
    metodoRequiereReferencia(valores.metodo) &&
    valores.referencia.trim() === ""
  ) {
    errores.referencia =
      "La referencia es obligatoria para transferencias y depósitos.";
  } else if (valores.referencia.trim().length > 100) {
    errores.referencia = "La referencia no debe superar los 100 caracteres.";
  }

  if (valores.notas.trim().length > 1000) {
    errores.notas = "Las observaciones no deben superar los 1000 caracteres.";
  }

  return errores;
}
