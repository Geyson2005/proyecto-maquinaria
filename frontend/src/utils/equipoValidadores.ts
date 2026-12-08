import type { EquipoFormularioValores, EstadoManual } from "../types/equipo";
import { diasEntre } from "./fechas";
import { requiereMotivo } from "./equipoEstado";
import type { CampoErrores } from "./validadores";

export const MAXIMO_ARCHIVO_KB = 5120;
export const MAXIMO_DIAS_RANGO = 366;

const PATRON_CODIGO = /^[A-Za-z0-9._-]+$/;
const PATRON_FECHA = /^\d{4}-\d{2}-\d{2}$/;
const EXTENSIONES_ARCHIVO = ["jpg", "jpeg", "png", "webp", "pdf"];

function longitud(valor: string): number {
  return valor.trim().length;
}

export function validarEquipoFormulario(
  valores: EquipoFormularioValores,
): CampoErrores {
  const errores: CampoErrores = {};
  const codigo = valores.codigo.trim();

  if (codigo === "") {
    errores.codigo = "El código es obligatorio.";
  } else if (!PATRON_CODIGO.test(codigo)) {
    errores.codigo =
      "El código solo puede contener letras, números, punto, guion y guion bajo.";
  } else if (codigo.length < 3 || codigo.length > 30) {
    errores.codigo = "El código debe tener entre 3 y 30 caracteres.";
  }

  if (longitud(valores.nombre) < 3 || longitud(valores.nombre) > 150) {
    errores.nombre = "El nombre debe tener entre 3 y 150 caracteres.";
  }

  if (valores.categoria_id.trim() === "") {
    errores.categoria_id = "Seleccione una categoría.";
  }

  if (longitud(valores.marca) === 0) {
    errores.marca = "La marca es obligatoria.";
  } else if (longitud(valores.marca) > 100) {
    errores.marca = "La marca no debe superar los 100 caracteres.";
  }

  if (longitud(valores.modelo) === 0) {
    errores.modelo = "El modelo es obligatorio.";
  } else if (longitud(valores.modelo) > 100) {
    errores.modelo = "El modelo no debe superar los 100 caracteres.";
  }

  if (longitud(valores.numero_serie) > 100) {
    errores.numero_serie =
      "El número de serie no debe superar los 100 caracteres.";
  }

  if (longitud(valores.descripcion) > 2000) {
    errores.descripcion = "La descripción no debe superar los 2000 caracteres.";
  }

  if (longitud(valores.ubicacion) === 0) {
    errores.ubicacion = "La ubicación es obligatoria.";
  } else if (longitud(valores.ubicacion) > 150) {
    errores.ubicacion = "La ubicación no debe superar los 150 caracteres.";
  }

  const tarifa = valores.tarifa_diaria.trim();

  if (tarifa !== "") {
    const numero = Number(tarifa.replace(",", "."));

    if (!Number.isFinite(numero) || numero < 0) {
      errores.tarifa_diaria = "La tarifa debe ser un número mayor o igual a cero.";
    } else if (numero > 99999999.99) {
      errores.tarifa_diaria = "La tarifa es demasiado alta.";
    }
  }

  return errores;
}

export function validarEstadoCambiar(
  destino: EstadoManual | "",
  motivo: string,
): CampoErrores {
  const errores: CampoErrores = {};

  if (destino === "") {
    errores.estado = "Seleccione el nuevo estado.";

    return errores;
  }

  if (requiereMotivo(destino) && motivo.trim() === "") {
    errores.motivo = "Debe indicar el motivo del cambio de estado.";
  } else if (motivo.trim().length > 500) {
    errores.motivo = "El motivo no debe superar los 500 caracteres.";
  }

  return errores;
}

export function validarFechaRango(
  inicio: string,
  fin: string,
  maximoDias: number = MAXIMO_DIAS_RANGO,
): CampoErrores {
  const errores: CampoErrores = {};

  if (!PATRON_FECHA.test(inicio)) {
    errores.inicio = "Indique la fecha inicial.";
  }

  if (!PATRON_FECHA.test(fin)) {
    errores.fin = "Indique la fecha final.";
  }

  if (errores.inicio || errores.fin) {
    return errores;
  }

  if (fin < inicio) {
    errores.fin = "La fecha final no puede ser anterior a la inicial.";
  } else if (diasEntre(inicio, fin) > maximoDias) {
    errores.fin = `El rango de fechas no puede superar los ${maximoDias} días.`;
  }

  return errores;
}


export function validarArchivo(archivo: {
  name: string;
  size: number;
}): string | null {
  const extension = archivo.name.includes(".")
    ? (archivo.name.split(".").pop() ?? "").toLowerCase()
    : "";

  if (!EXTENSIONES_ARCHIVO.includes(extension)) {
    return "Formato no permitido. Use JPG, PNG, WEBP o PDF.";
  }

  if (archivo.size > MAXIMO_ARCHIVO_KB * 1024) {
    return `El archivo supera el tamaño máximo de ${MAXIMO_ARCHIVO_KB} KB.`;
  }

  return null;
}
