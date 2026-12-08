import type {
  ValoresCierreMantenimiento,
  ValoresFormularioMantenimiento,
  TipoMantenimiento,
} from "../types/mantenimiento";
import { hoyISO } from "./fechas";
import type { CampoErrores } from "./validadores";

const PATRON_FECHA = /^\d{4}-\d{2}-\d{2}$/;

export function validarMantenimiento(
  valores: ValoresFormularioMantenimiento,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};
  const descripcion = valores.descripcion.trim();

  if (valores.equipo_id.trim() === "") {
    errores.equipo_id = "Seleccione el equipo.";
  }

  if (valores.tipo === "") {
    errores.tipo = "Indique el tipo de mantenimiento.";
  }

  if (!PATRON_FECHA.test(valores.fecha_inicio)) {
    errores.fecha_inicio = "Indique la fecha de inicio.";
  } else if (valores.fecha_inicio < hoy) {
    errores.fecha_inicio = "La fecha de inicio no puede ser anterior a hoy.";
  }

  if (
    valores.fecha_fin !== "" &&
    PATRON_FECHA.test(valores.fecha_inicio) &&
    valores.fecha_fin < valores.fecha_inicio
  ) {
    errores.fecha_fin = "La fecha de fin no puede ser anterior a la de inicio.";
  }

  if (descripcion === "") {
    errores.descripcion = "Describa el trabajo a realizar.";
  } else if (descripcion.length < 3) {
    errores.descripcion = "La descripción debe tener al menos 3 caracteres.";
  } else if (descripcion.length > 2000) {
    errores.descripcion = "La descripción no debe superar los 2000 caracteres.";
  }

  if (valores.notas.trim().length > 2000) {
    errores.notas = "Las observaciones no deben superar los 2000 caracteres.";
  }

  if (valores.tecnico_id.trim() === "") {
    errores.tecnico_id = "Seleccione el responsable.";
  }

  return errores;
}

export function validarCierre(
  valores: ValoresCierreMantenimiento,
  tipo: TipoMantenimiento,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};

  if (valores.notas_cierre.trim().length > 2000) {
    errores.notas_cierre =
      "Las notas de cierre no deben superar los 2000 caracteres.";
  }

  // La próxima fecha solo aplica al mantenimiento preventivo.
  if (tipo === "preventivo" && valores.fecha_proximo_mantenimiento !== "") {
    if (
      !PATRON_FECHA.test(valores.fecha_proximo_mantenimiento) ||
      valores.fecha_proximo_mantenimiento <= hoy
    ) {
      errores.fecha_proximo_mantenimiento =
        "La próxima fecha debe ser posterior a hoy.";
    }
  }

  return errores;
}
