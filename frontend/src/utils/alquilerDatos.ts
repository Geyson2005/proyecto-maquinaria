import type {
  DetalleBorrador,
  DetalleClase,
  AlquilerSolicitud,
  AlquilerSolicitudDatos,
  SolicitudFormularioValores,
  SolicitudDetalleDatos,
} from "../types/alquileres";
import type { CampoErrores } from "./validadores";

let contador = 0;

function nuevoDetalleClave(): string {
  contador += 1;

  return `item-${contador}`;
}

export function vacioDetalle(clase: DetalleClase): DetalleBorrador {
  return {
    key: nuevoDetalleClave(),
    clase,
    equipo_id: "",
    categoria_id: "",
    cantidad: "1",
  };
}

export function vacioSolicitudValores(): SolicitudFormularioValores {
  return {
    cliente_id: "",
    inicio_solicitado: "",
    fin_solicitado: "",
    notas: "",
    detalles: [vacioDetalle("equipos")],
  };
}

export function aSolicitudDatos(
  valores: SolicitudFormularioValores,
): AlquilerSolicitudDatos {
  const notas = valores.notas.trim();

  const detalles: SolicitudDetalleDatos[] = valores.detalles.map((detalle) =>
    detalle.clase === "equipos"
      ? { equipo_id: Number(detalle.equipo_id) }
      : {
          categoria_id: Number(detalle.categoria_id),
          cantidad: Number(detalle.cantidad),
        },
  );

  return {
    cliente_id: Number(valores.cliente_id),
    inicio_solicitado: valores.inicio_solicitado,
    fin_solicitado: valores.fin_solicitado,
    notas: notas === "" ? null : notas,
    detalles,
  };
}

export function valoresDesdeSolicitud(solicitud: AlquilerSolicitud): SolicitudFormularioValores {
  return {
    cliente_id:
      solicitud.cliente_id === null ? "" : String(solicitud.cliente_id),
    inicio_solicitado: solicitud.inicio_solicitado,
    fin_solicitado: solicitud.fin_solicitado,
    notas: solicitud.notas ?? "",
    detalles: (solicitud.detalles ?? []).map((detalle) => ({
      key: nuevoDetalleClave(),
      clase: detalle.equipo_id !== null ? "equipos" : "categoria",
      equipo_id: detalle.equipo_id === null ? "" : String(detalle.equipo_id),
      categoria_id: detalle.categoria_id === null ? "" : String(detalle.categoria_id),
      cantidad: String(detalle.cantidad),
    })),
  };
}


export function mapearServidorErrores(errores: CampoErrores): CampoErrores {
  const mapeado: CampoErrores = {};

  for (const [clave, mensaje] of Object.entries(errores)) {
    const coincidencia = /^detalles\.(\d+)\./.exec(clave);
    mapeado[coincidencia ? `detalle_${coincidencia[1]}` : clave] = mensaje;
  }

  return mapeado;
}
