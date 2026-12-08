import type {
  EntregaFormularioValores,
  IncidenciaFormularioValores,
  ValoresFormularioAlquilerDirecto,
  DevolucionFormularioValores,
} from "../types/alquilerOperaciones";
import { hoyISO } from "./fechas";
import type { CampoErrores } from "./validadores";

const PATRON_FECHA = /^\d{4}-\d{2}-\d{2}$/;
const MAXIMO_DETALLES = 20;


export function validarMonto(sinProcesar: string): string | null {
  const valor = sinProcesar.trim();

  if (valor === "") {
    return null;
  }

  const numero = Number(valor.replace(",", "."));

  return Number.isFinite(numero) && numero >= 0 && numero <= 9999999999.99
    ? null
    : "El monto total debe ser un número mayor o igual a cero.";
}

export function validarAlquilerDirecto(
  valores: ValoresFormularioAlquilerDirecto,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};

  if (valores.cliente_id.trim() === "") {
    errores.cliente_id = "Seleccione el cliente.";
  }

  if (!PATRON_FECHA.test(valores.fecha_inicio)) {
    errores.fecha_inicio = "Indique la fecha de inicio.";
  } else if (valores.fecha_inicio < hoy) {
    errores.fecha_inicio = "La fecha de inicio no puede ser anterior a hoy.";
  }

  if (!PATRON_FECHA.test(valores.fecha_devolucion_prevista)) {
    errores.fecha_devolucion_prevista = "Indique la fecha prevista de devolución.";
  } else if (
    PATRON_FECHA.test(valores.fecha_inicio) &&
    valores.fecha_devolucion_prevista < valores.fecha_inicio
  ) {
    errores.fecha_devolucion_prevista =
      "La fecha prevista de devolución no puede ser anterior al inicio.";
  }

  if (valores.ids_equipos.length === 0) {
    errores.ids_equipos = "Seleccione al menos un equipo.";
  } else if (valores.ids_equipos.length > MAXIMO_DETALLES) {
    errores.ids_equipos = `No puede alquilar más de ${MAXIMO_DETALLES} equipos.`;
  }

  const monto = validarMonto(valores.monto_total);
  if (monto) {
    errores.monto_total = monto;
  }

  return errores;
}

export function validarEntrega(
  valores: EntregaFormularioValores,
  hoy: string = hoyISO(),
  alquilerInicio = "",
): CampoErrores {
  const errores: CampoErrores = {};

  if (!PATRON_FECHA.test(valores.fecha_entrega)) {
    errores.fecha_entrega = "Indique la fecha de entrega.";
  } else if (valores.fecha_entrega > hoy) {
    errores.fecha_entrega = "La fecha de entrega no puede ser futura.";
  } else if (alquilerInicio !== "" && valores.fecha_entrega < alquilerInicio) {
    errores.fecha_entrega =
      "La fecha de entrega no puede ser anterior al inicio del alquiler.";
  }

  if (!valores.lineas.some((linea) => linea.seleccionado)) {
    errores.detalles = "Seleccione al menos un equipo para entregar.";
  }

  if (valores.nombre_receptor.trim().length > 150) {
    errores.nombre_receptor =
      "El nombre de quien recibe no debe superar los 150 caracteres.";
  }

  return errores;
}

export function validarDevolucion(
  valores: DevolucionFormularioValores,
  hoy: string = hoyISO(),
): CampoErrores {
  const errores: CampoErrores = {};
  const seleccionado = valores.lineas.filter((linea) => linea.seleccionado);

  if (!PATRON_FECHA.test(valores.fecha_devolucion)) {
    errores.fecha_devolucion = "Indique la fecha real de devolución.";
  } else if (valores.fecha_devolucion > hoy) {
    errores.fecha_devolucion = "La fecha real de devolución no puede ser futura.";
  } else if (
    seleccionado.some(
      (linea) =>
        linea.fecha_entrega !== null && valores.fecha_devolucion < linea.fecha_entrega,
    )
  ) {
    errores.fecha_devolucion =
      "La fecha real de devolución no puede ser anterior a la entrega.";
  }

  if (seleccionado.length === 0) {
    errores.detalles = "Seleccione al menos un equipo devuelto.";
  }

  valores.lineas.forEach((linea, indice) => {
    if (!linea.seleccionado) {
      return;
    }

    const tieneDano =
      linea.descripcion_dano.trim() !== "" || linea.elementos_faltantes.trim() !== "";

    if (linea.resultado === "danado" && !tieneDano) {
      errores[`linea_${indice}`] = "Describa el daño o los faltantes del equipo.";
    } else if (linea.resultado === "bueno" && tieneDano) {
      errores[`linea_${indice}`] =
        "Un equipo en buen estado no puede tener daños ni faltantes.";
    }
  });

  return errores;
}

export function validarIncidencia(valores: IncidenciaFormularioValores): CampoErrores {
  const errores: CampoErrores = {};
  const descripcion = valores.descripcion.trim();

  if (valores.equipo_id.trim() === "") {
    errores.equipo_id = "Seleccione el equipo.";
  }

  if (valores.tipo === "") {
    errores.tipo = "Indique el tipo de incidencia.";
  }

  if (valores.gravedad === "") {
    errores.gravedad = "Indique la severidad.";
  }

  if (descripcion === "") {
    errores.descripcion = "Describa la incidencia.";
  } else if (descripcion.length < 3) {
    errores.descripcion = "La descripción debe tener al menos 3 caracteres.";
  } else if (descripcion.length > 2000) {
    errores.descripcion = "La descripción no debe superar los 2000 caracteres.";
  }

  return errores;
}
