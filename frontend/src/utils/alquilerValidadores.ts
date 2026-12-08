import type { SolicitudFormularioValores } from "../types/alquileres";
import { hoyISO } from "./fechas";
import type { CampoErrores } from "./validadores";

export const MAXIMO_DETALLES = 20;

const PATRON_FECHA = /^\d{4}-\d{2}-\d{2}$/;

interface ErroresPeriodo {
  inicio?: string;
  fin?: string;
}

function validarPeriodo(
  inicio: string,
  fin: string,
  hoy: string,
): ErroresPeriodo {
  const errores: ErroresPeriodo = {};

  if (!PATRON_FECHA.test(inicio)) {
    errores.inicio = "Indique la fecha inicial.";
  } else if (inicio < hoy) {
    errores.inicio = "La fecha inicial no puede ser anterior a hoy.";
  }

  if (!PATRON_FECHA.test(fin)) {
    errores.fin = "Indique la fecha final.";
  } else if (PATRON_FECHA.test(inicio) && fin < inicio) {
    errores.fin = "La fecha final no puede ser anterior a la inicial.";
  }

  return errores;
}

export function validarSolicitudFormulario(
  valores: SolicitudFormularioValores,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};

  if (valores.cliente_id.trim() === "") {
    errores.cliente_id = "Seleccione el cliente.";
  }

  const periodo = validarPeriodo(
    valores.inicio_solicitado,
    valores.fin_solicitado,
    hoy,
  );
  if (periodo.inicio) errores.inicio_solicitado = periodo.inicio;
  if (periodo.fin) errores.fin_solicitado = periodo.fin;

  if (valores.notas.trim().length > 2000) {
    errores.notas = "Las observaciones no deben superar los 2000 caracteres.";
  }

  if (valores.detalles.length === 0) {
    errores.detalles = "Agregue al menos un equipo o una categoría.";
  } else if (valores.detalles.length > MAXIMO_DETALLES) {
    errores.detalles = `No puede solicitar más de ${MAXIMO_DETALLES} ítems.`;
  }

  const vistoEquipo = new Set<string>();
  const vistoCategoria = new Set<string>();

  valores.detalles.forEach((detalle, indice) => {
    const clave = `detalle_${indice}`;

    if (detalle.clase === "equipos") {
      if (detalle.equipo_id === "") {
        errores[clave] = "Seleccione un equipo.";
      } else if (vistoEquipo.has(detalle.equipo_id)) {
        errores[clave] = "El equipo está repetido en la solicitud.";
      }
      vistoEquipo.add(detalle.equipo_id);

      return;
    }

    if (detalle.categoria_id === "") {
      errores[clave] = "Seleccione una categoría.";
    } else if (vistoCategoria.has(detalle.categoria_id)) {
      errores[clave] = "La categoría está repetida en la solicitud.";
    } else if (
      !/^\d+$/.test(detalle.cantidad.trim()) ||
      Number(detalle.cantidad) < 1 ||
      Number(detalle.cantidad) > 99
    ) {
      errores[clave] = "La cantidad debe ser un número entre 1 y 99.";
    }
    vistoCategoria.add(detalle.categoria_id);
  });

  return errores;
}

export interface EntradaFormularioReserva {
  cliente_id: string;
  fecha_inicio: string;
  fecha_fin: string;
  ids_equipos: number[];
}

export function validarReservaFechas(
  inicio: string,
  fin: string,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};
  const periodo = validarPeriodo(inicio, fin, hoy);

  if (periodo.inicio) errores.fecha_inicio = periodo.inicio;
  if (periodo.fin) errores.fecha_fin = periodo.fin;

  return errores;
}

export function validarReservaFormulario(
  valores: EntradaFormularioReserva,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = validarReservaFechas(
    valores.fecha_inicio,
    valores.fecha_fin,
    hoy,
  );

  if (valores.cliente_id.trim() === "") {
    errores.cliente_id = "Seleccione el cliente.";
  }

  if (valores.ids_equipos.length === 0) {
    errores.ids_equipos = "Seleccione al menos un equipo.";
  } else if (valores.ids_equipos.length > MAXIMO_DETALLES) {
    errores.ids_equipos = `No puede reservar más de ${MAXIMO_DETALLES} equipos.`;
  }

  return errores;
}


export function validarCategoriaSeleccion(
  categoriaNombre: string,
  cantidad: number,
  seleccionado: number,
): string | null {
  return seleccionado === cantidad
    ? null
    : `Seleccione exactamente ${cantidad} equipo(s) de la categoría ${categoriaNombre}.`;
}

export function validarMotivo(
  motivo: string,
  requerido: boolean,
  requeridoMensaje: string,
): string | null {
  if (requerido && motivo.trim() === "") {
    return requeridoMensaje;
  }

  if (motivo.trim().length > 500) {
    return "El motivo no debe superar los 500 caracteres.";
  }

  return null;
}
