import type {
  ValoresFormularioPago,
  MetodoPago,
  DatosPago,
} from "../types/pagos";

function vacioANulo(valor: string): string | null {
  const texto = valor.trim();

  return texto === "" ? null : texto;
}

export function aDatosPago(valores: ValoresFormularioPago): DatosPago {
  return {
    monto: Number(valores.monto.trim().replace(",", ".")),
    metodo: valores.metodo as MetodoPago,
    fecha_pago: valores.fecha_pago,
    referencia: vacioANulo(valores.referencia),
    notas: vacioANulo(valores.notas),
  };
}
