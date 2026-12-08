import { useState } from "react";
import { useConsultar } from "../hooks/useConsultar";
import {
  obtenerCotizacion,
  obtenerCotizacionDocumento,
} from "../services/alquilerSolicitudServicio";
import { obtenerErrorMensaje } from "../utils/errores";
import { abiertoHtmlDocumento } from "../utils/archivos";
import { claseCelda, claseEncabezado } from "../utils/estilos";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";

export function CotizacionPanel({ solicitudId }: { solicitudId: number }) {
  const {
    datos,
    cargando,
    error,
  } = useConsultar(obtenerCotizacion, solicitudId);
  const [documentoError, establecerDocumentoError] = useState<string | null>(
    null,
  );
  const [abriendo, establecerAbriendo] = useState(false);

  async function manejarAbierto() {
    establecerDocumentoError(null);
    establecerAbriendo(true);
    try {
      abiertoHtmlDocumento(await obtenerCotizacionDocumento(solicitudId));
    } catch (errorCapturado) {
      establecerDocumentoError(obtenerErrorMensaje(errorCapturado));
    } finally {
      establecerAbriendo(false);
    }
  }

  if (error) {
    return <Alerta variante="error">{error}</Alerta>;
  }

  if (cargando || datos === null) {
    return <p className="text-sm text-slate-500">Calculando cotización...</p>;
  }

  return (
    <div className="space-y-3">
      {documentoError && <Alerta variante="error">{documentoError}</Alerta>}

      {!datos.completa && (
        <Alerta variante="informacion">
          <p className="mb-1 font-medium">La cotización está incompleta:</p>
          <ul className="list-disc pl-5">
            {datos.no_calculable.map((detalle, indice) => (
              <li
                key={indice}
              >{`${detalle.codigo ? `${detalle.codigo} · ` : ""}${detalle.nombre}: ${detalle.motivo}`}</li>
            ))}
          </ul>
        </Alerta>
      )}

      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={claseEncabezado}>Equipo</th>
              <th className={claseEncabezado}>Tarifa diaria</th>
              <th className={claseEncabezado}>Días</th>
              <th className={claseEncabezado}>Subtotal</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {datos.lineas.map((linea) => (
              <tr key={linea.codigo}>
                <td
                  className={claseCelda}
                >{`${linea.codigo} · ${linea.nombre}`}</td>
                <td className={claseCelda}>{linea.tarifa_diaria}</td>
                <td className={claseCelda}>{linea.dias}</td>
                <td className={claseCelda}>{linea.subtotal}</td>
              </tr>
            ))}
          </tbody>
          <tfoot>
            <tr className="font-semibold">
              <td className={claseCelda} colSpan={3}>
                Total estimado
              </td>
              <td className={claseCelda}>{datos.total}</td>
            </tr>
          </tfoot>
        </table>
      </div>

      <Boton
        onClick={manejarAbierto}
        cargando={abriendo}
        disabled={!datos.completa}
      >
        Ver documento
      </Boton>
    </div>
  );
}
