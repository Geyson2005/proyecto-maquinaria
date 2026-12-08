import type {
  EntregaFormularioValores,
  EntregaDatos,
  IncidenciaFormularioValores,
  IncidenciaDatos,
  ValoresFormularioAlquilerDirecto,
  AlquilerDetalle,
  AlquilerDatos,
  DevolucionFormularioValores,
  DevolucionDatos,
} from "../types/alquilerOperaciones";
import { hoyISO } from "./fechas";
import type { CampoErrores } from "./validadores";

function vacioANull(valor: string): string | null {
  const texto = valor.trim();

  return texto === "" ? null : texto;
}

export function vacioEntregaValores(detalles: AlquilerDetalle[]): EntregaFormularioValores {
  return {
    fecha_entrega: hoyISO(),
    nombre_receptor: "",
    notas: "",
    lineas: detalles
      .filter((detalle) => detalle.equipos !== null)
      .map((detalle) => ({
        equipo_id: detalle.equipo_id,
        codigo: detalle.equipos?.codigo ?? "",
        nombre: detalle.equipos?.nombre ?? "",
        seleccionado: true,
        condicion: "bueno",
        accesorios: "",
        observaciones: "",
      })),
  };
}

export function vacioDevolucionValores(detalles: AlquilerDetalle[]): DevolucionFormularioValores {
  return {
    fecha_devolucion: hoyISO(),
    notas: "",
    lineas: detalles
      .filter((detalle) => detalle.equipos !== null)
      .map((detalle) => ({
        equipo_id: detalle.equipo_id,
        codigo: detalle.equipos?.codigo ?? "",
        nombre: detalle.equipos?.nombre ?? "",
        fecha_entrega: detalle.fecha_entrega,
        seleccionado: true,
        condicion: "bueno",
        resultado: "bueno",
        accesorios: "",
        elementos_faltantes: "",
        descripcion_dano: "",
        observaciones: "",
      })),
  };
}

export function aEntregaDatos(valores: EntregaFormularioValores): EntregaDatos {
  return {
    fecha_entrega: valores.fecha_entrega,
    nombre_receptor: vacioANull(valores.nombre_receptor),
    notas: vacioANull(valores.notas),
    detalles: valores.lineas
      .filter((linea) => linea.seleccionado)
      .map((linea) => ({
        equipo_id: linea.equipo_id,
        condicion: linea.condicion,
        accesorios: vacioANull(linea.accesorios),
        observaciones: vacioANull(linea.observaciones),
      })),
  };
}

export function aDevolucionDatos(valores: DevolucionFormularioValores): DevolucionDatos {
  return {
    fecha_devolucion: valores.fecha_devolucion,
    notas: vacioANull(valores.notas),
    detalles: valores.lineas
      .filter((linea) => linea.seleccionado)
      .map((linea) => ({
        equipo_id: linea.equipo_id,
        condicion: linea.condicion,
        resultado: linea.resultado,
        accesorios: vacioANull(linea.accesorios),
        elementos_faltantes: vacioANull(linea.elementos_faltantes),
        descripcion_dano: vacioANull(linea.descripcion_dano),
        observaciones: vacioANull(linea.observaciones),
      })),
  };
}

export function aDirectoAlquilerDatos(
  valores: ValoresFormularioAlquilerDirecto,
): AlquilerDatos {
  const monto = valores.monto_total.trim();

  return {
    cliente_id: Number(valores.cliente_id),
    fecha_inicio: valores.fecha_inicio,
    fecha_devolucion_prevista: valores.fecha_devolucion_prevista,
    ids_equipos: valores.ids_equipos,
    monto_total: monto === "" ? null : Number(monto.replace(",", ".")),
  };
}

export function aIncidenciaDatos(valores: IncidenciaFormularioValores): IncidenciaDatos {
  return {
    equipo_id: Number(valores.equipo_id),
    tipo: valores.tipo as IncidenciaDatos["tipo"],
    gravedad: valores.gravedad as IncidenciaDatos["gravedad"],
    descripcion: valores.descripcion.trim(),
  };
}


export function seleccionadoIndices(lineas: { seleccionado: boolean }[]): number[] {
  return lineas.flatMap((linea, indice) => (linea.seleccionado ? [indice] : []));
}


export function mapearDetalleErrores(
  errores: CampoErrores,
  indices: number[],
): CampoErrores {
  const mapeado: CampoErrores = {};

  for (const [clave, mensaje] of Object.entries(errores)) {
    const coincidencia = /^detalles\.(\d+)\./.exec(clave);

    if (coincidencia) {
      mapeado[`linea_${indices[Number(coincidencia[1])] ?? coincidencia[1]}`] = mensaje;
    } else {
      mapeado[clave] = mensaje;
    }
  }

  return mapeado;
}
