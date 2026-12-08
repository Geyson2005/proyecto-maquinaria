import { useRef, useState, type ChangeEvent } from "react";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useConsultar } from "../../hooks/useConsultar";
import {
  descargarEquipoArchivo,
  listaEquipoArchivos,
  subirEquipoArchivo,
} from "../../services/equipoArchivoServicio";
import type { EquipoArchivo } from "../../types/equipo";
import { validarArchivo } from "../../utils/equipoValidadores";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { formatoTamano, guardarBlob } from "../../utils/archivos";
import { formatoFechaHora } from "../../utils/formato";
import { claseCelda, claseEncabezado } from "../../utils/estilos";

interface PropiedadesEquipoArchivosPestana {
  equipoId: number;
  puedeSubir: boolean;
}

export function EquipoArchivosPestana({
  equipoId,
  puedeSubir,
}: PropiedadesEquipoArchivosPestana) {
  const { datos, cargando, error, recargar } = useConsultar(
    listaEquipoArchivos,
    equipoId,
  );
  const [seleccionado, establecerSeleccionado] = useState<File | null>(null);
  const [archivoError, establecerArchivoError] = useState<string | null>(null);
  const [aviso, establecerAviso] = useState<string | null>(null);
  const [subiendo, establecerSubiendo] = useState(false);
  const entradaReferencia = useRef<HTMLInputElement>(null);

  const filas = datos ?? [];

  function manejarSeleccionar(evento: ChangeEvent<HTMLInputElement>) {
    const archivo = evento.target.files?.[0] ?? null;

    establecerSeleccionado(archivo);
    establecerArchivoError(archivo === null ? null : validarArchivo(archivo));
    establecerAviso(null);
  }

  async function manejarSubir() {
    if (seleccionado === null) {
      establecerArchivoError("Seleccione un archivo.");
      return;
    }

    const clienteError = validarArchivo(seleccionado);
    if (clienteError) {
      establecerArchivoError(clienteError);
      return;
    }

    establecerSubiendo(true);
    establecerArchivoError(null);
    try {
      await subirEquipoArchivo(equipoId, seleccionado);
      establecerSeleccionado(null);
      if (entradaReferencia.current) {
        entradaReferencia.current.value = "";
      }
      establecerAviso("Archivo cargado correctamente.");
      recargar();
    } catch (errorCapturado) {
      establecerArchivoError(obtenerCampoErrores(errorCapturado).archivo ?? obtenerErrorMensaje(errorCapturado));
    } finally {
      establecerSubiendo(false);
    }
  }

  async function manejarDescargar(archivo: EquipoArchivo) {
    try {
      guardarBlob(await descargarEquipoArchivo(archivo), archivo.nombre_original);
    } catch (errorCapturado) {
      establecerArchivoError(obtenerErrorMensaje(errorCapturado));
    }
  }

  return (
    <div className="space-y-4">
      {aviso && (
        <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
          {aviso}
        </Alerta>
      )}

      {puedeSubir && (
        <div className="space-y-2">
          <div className="flex flex-wrap items-center gap-2">
            <input
              ref={entradaReferencia}
              type="file"
              accept=".jpg,.jpeg,.png,.webp,.pdf"
              onChange={manejarSeleccionar}
              aria-label="Seleccionar archivo"
              className="text-sm"
            />
            <Boton onClick={manejarSubir} cargando={subiendo}>
              Subir archivo
            </Boton>
          </div>
          <p className="text-xs text-slate-500">
            Formatos permitidos: JPG, PNG, WEBP o PDF. Tamaño máximo: 5 MB.
          </p>
          {archivoError && <Alerta variante="error">{archivoError}</Alerta>}
        </div>
      )}

      {!puedeSubir && archivoError && <Alerta variante="error">{archivoError}</Alerta>}

      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-slate-200 text-sm">
          <thead className="bg-slate-50">
            <tr>
              <th className={claseEncabezado}>Archivo</th>
              <th className={claseEncabezado}>Tipo</th>
              <th className={claseEncabezado}>Tamaño</th>
              <th className={claseEncabezado}>Cargado el</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-slate-100">
            {error && (
              <TablaMensaje colSpan={4} tono="error">
                {error}
              </TablaMensaje>
            )}
            {!error && cargando && filas.length === 0 && (
              <TablaMensaje colSpan={4}>Cargando adjuntos...</TablaMensaje>
            )}
            {!error && !cargando && filas.length === 0 && (
              <TablaMensaje colSpan={4}>
                El equipo no tiene archivos adjuntos.
              </TablaMensaje>
            )}
            {!error &&
              filas.map((archivo) => (
                <tr key={archivo.id}>
                  <td className={claseCelda}>
                    <button
                      type="button"
                      onClick={() => manejarDescargar(archivo)}
                      className="text-blue-700 hover:underline"
                    >
                      {archivo.nombre_original}
                    </button>
                  </td>
                  <td className={claseCelda}>
                    {archivo.clase === "foto" ? "Fotografía" : "Documento"}
                  </td>
                  <td className={claseCelda}>{formatoTamano(archivo.tamano)}</td>
                  <td className={claseCelda}>{formatoFechaHora(archivo.created_at)}</td>
                </tr>
              ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
