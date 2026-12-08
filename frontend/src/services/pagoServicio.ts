import type { Paginado } from "../types/api";
import type {
  Pago,
  ParametrosListaPagos,
  DatosPago,
  ResultadoPago,
  ResumenPagosAlquiler,
} from "../types/pagos";
import { limpiarParametros } from "../utils/http";
import { api } from "./api";

interface RespuestaPago {
  data: Pago;
  resumen_alquiler: ResumenPagosAlquiler;
}

export async function listarPagos(
  parametros: ParametrosListaPagos,
): Promise<Paginado<Pago>> {
  const { data: datos } = await api.get<Paginado<Pago>>("/v1/pagos", {
    params: limpiarParametros(parametros),
  });
  return datos;
}

export async function registrarPago(
  alquilerId: number,
  datosEnvio: DatosPago,
): Promise<ResultadoPago> {
  const { data: datos } = await api.post<RespuestaPago>(
    `/v1/alquileres/${alquilerId}/pagos`,
    datosEnvio,
  );
  return { pago: datos.data, resumen: datos.resumen_alquiler };
}

export async function anularPago(
  id: number,
  motivo: string,
): Promise<ResultadoPago> {
  const { data: datos } = await api.post<RespuestaPago>(`/v1/pagos/${id}/anular`, {
    motivo,
  });
  return { pago: datos.data, resumen: datos.resumen_alquiler };
}
