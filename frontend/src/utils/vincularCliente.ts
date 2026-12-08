import type { DatosVincularCliente } from "../types/asistente";
import type { AlquilerSolicitud } from "../types/alquileres";
import type { CampoErrores } from "./validadores";

export type ModoVinculacion = "existente" | "nuevo";

export interface ValoresVinculacion {
  modo: ModoVinculacion;
  cliente_id: string;
  tipo_documento: string;
}

export const TIPOS_DOCUMENTO_VINCULACION = [
  { valor: "dni", etiqueta: "DNI" },
  { valor: "ruc", etiqueta: "RUC" },
  { valor: "ce", etiqueta: "Carné de extranjería" },
  { valor: "pasaporte", etiqueta: "Pasaporte" },
];

const PATRONES: Record<string, RegExp> = {
  dni: /^\d{8}$/,
  ruc: /^\d{11}$/,
  ce: /^[A-Za-z0-9]{9,12}$/,
  pasaporte: /^[A-Za-z0-9]{6,12}$/,
};

export function puedeVincularCliente(
  solicitud: Pick<AlquilerSolicitud, "cliente_id" | "estado">,
): boolean {
  return (
    solicitud.cliente_id === null &&
    (solicitud.estado === "pendiente" || solicitud.estado === "aprobada")
  );
}

export function documentoCorrespondeAlTipo(
  tipo: string,
  documento: string | null,
): boolean {
  const patron = PATRONES[tipo];

  return (
    patron !== undefined && documento !== null && patron.test(documento.trim())
  );
}

export function validarVinculacion(
  valores: ValoresVinculacion,
  documentoSolicitante: string | null,
  nombreDuplicado: string | null,
): CampoErrores {
  const errores: CampoErrores = {};

  if (valores.modo === "existente") {
    if (valores.cliente_id.trim() === "") {
      errores.cliente_id = "Seleccione el cliente.";
    }

    return errores;
  }

  if (valores.tipo_documento === "") {
    errores.tipo_documento = "Indique el tipo de documento del solicitante.";
  } else if (!documentoCorrespondeAlTipo(valores.tipo_documento, documentoSolicitante)) {
    errores.tipo_documento =
      "El documento del solicitante no corresponde al tipo de documento elegido.";
  } else if (nombreDuplicado !== null) {
    errores.tipo_documento = `Ya existe un cliente con ese documento (${nombreDuplicado}). Vincúlelo en lugar de crear uno nuevo.`;
  }

  return errores;
}

export function prepararVinculacion(valores: ValoresVinculacion): DatosVincularCliente {
  return valores.modo === "existente"
    ? { cliente_id: Number(valores.cliente_id) }
    : { crear_cliente: true, tipo_documento: valores.tipo_documento };
}
