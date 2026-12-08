import { useState, type FormEvent } from "react";
import { cambiarEquipoEstado } from "../services/equipoServicio";
import type { Compromiso, Equipo, EstadoManual } from "../types/equipo";
import type { ReferenciaIncidenciaAbierta } from "../types/alquilerOperaciones";
import {
  obtenerCompromisos,
  obtenerAbiertoIncidencias,
} from "../utils/apiErrores";
import { formatoPeriodo } from "../utils/fechas";
import {
  TRANSICIONES_MANUALES,
  ETIQUETAS_ESTADO,
  requiereMotivo,
} from "../utils/equipoEstado";
import { validarEstadoCambiar } from "../utils/equipoValidadores";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesCambiarEstadoModal {
  equipo: Equipo;
  alCerrar: () => void;
  alCambiar: (actualizado: Equipo) => void;
}

export function CambiarEstadoModal({
  equipo,
  alCerrar,
  alCambiar,
}: PropiedadesCambiarEstadoModal) {
  const opciones = TRANSICIONES_MANUALES[equipo.estado];
  const [destino, establecerDestino] = useState<EstadoManual | "">("");
  const [motivo, establecerMotivo] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(
    null,
  );
  const [compromisos, establecerCompromisos] = useState<Compromiso[]>([]);
  const [incidenciasAbiertas, establecerIncidenciasAbiertas] = useState<
    ReferenciaIncidenciaAbierta[]
  >([]);
  const [guardando, establecerGuardando] = useState(false);

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);
    establecerCompromisos([]);
    establecerIncidenciasAbiertas([]);

    const validacion = validarEstadoCambiar(destino, motivo);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0 || destino === "") {
      return;
    }

    establecerGuardando(true);
    try {
      const actualizado = await cambiarEquipoEstado(equipo.id, {
        estado: destino,
        motivo: motivo.trim() === "" ? undefined : motivo.trim(),
      });
      alCambiar(actualizado);
    } catch (error) {
      const lista = obtenerCompromisos(error);
      if (lista.length > 0) {
        establecerCompromisos(lista);
      }

      const incidencias = obtenerAbiertoIncidencias(error);
      if (incidencias.length > 0) {
        establecerIncidenciasAbiertas(incidencias);
      }

      const servidorErrores = obtenerCampoErrores(error);
      if (Object.keys(servidorErrores).length > 0) {
        establecerErrores(servidorErrores);
      } else {
        establecerFormularioError(obtenerErrorMensaje(error));
      }
      establecerGuardando(false);
    }
  }

  return (
    <Modal
      titulo="Cambiar estado del equipo"
      alCerrar={alCerrar}
      pie={
        opciones.length > 0 ? (
          <>
            <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
              Cancelar
            </Boton>
            <Boton type="submit" form="formulario-estado" cargando={guardando}>
              Confirmar cambio
            </Boton>
          </>
        ) : (
          <Boton variante="secundario" onClick={alCerrar}>
            Cerrar
          </Boton>
        )
      }
    >
      <p className="mb-3 text-xs text-slate-500">
        {equipo.codigo} · {equipo.nombre}. Estado actual:{" "}
        {equipo.etiqueta_estado}.
      </p>

      {opciones.length === 0 ? (
        <Alerta variante="informacion">
          Este equipo no admite cambios manuales de estado.
        </Alerta>
      ) : (
        <form
          id="formulario-estado"
          onSubmit={manejarEnviar}
          noValidate
          className="space-y-3"
        >
          {formularioError && (
            <Alerta variante="error">{formularioError}</Alerta>
          )}

          {compromisos.length > 0 && (
            <div className="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
              <p className="mb-1 font-medium">
                Compromisos vigentes que impiden la desactivación:
              </p>
              <ul className="list-disc pl-5">
                {compromisos.map((compromiso) => (
                  <li
                    key={compromiso.bloqueo_id}
                  >{`${compromiso.etiqueta}: ${formatoPeriodo(compromiso.desde, compromiso.hasta)}`}</li>
                ))}
              </ul>
            </div>
          )}

          {incidenciasAbiertas.length > 0 && (
            <div className="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
              <p className="mb-1 font-medium">
                Incidencias que impiden volver a Disponible:
              </p>
              <ul className="list-disc pl-5">
                {incidenciasAbiertas.map((incidencia) => (
                  <li
                    key={incidencia.id}
                  >{`${incidencia.codigo}: ${incidencia.estado}`}</li>
                ))}
              </ul>
            </div>
          )}

          <FormularioCampo
            etiqueta="Nuevo estado"
            htmlFor="new-status"
            error={errores.estado}
            required
          >
            <select
              id="new-status"
              value={destino}
              onChange={(evento) =>
                establecerDestino(evento.target.value as EstadoManual | "")
              }
              className={campoClase(Boolean(errores.estado))}
            >
              <option value="">Seleccione el nuevo estado</option>
              {opciones.map((opcion) => (
                <option key={opcion} value={opcion}>
                  {ETIQUETAS_ESTADO[opcion]}
                </option>
              ))}
            </select>
          </FormularioCampo>

          <FormularioCampo
            etiqueta="Motivo"
            htmlFor="status-reason"
            error={errores.motivo}
            ayuda="Obligatorio al pasar a Mantenimiento o Inactivo."
            required={destino !== "" && requiereMotivo(destino)}
          >
            <textarea
              id="status-reason"
              rows={3}
              value={motivo}
              onChange={(evento) => establecerMotivo(evento.target.value)}
              className={campoClase(Boolean(errores.motivo))}
              aria-invalid={Boolean(errores.motivo)}
            />
          </FormularioCampo>
        </form>
      )}
    </Modal>
  );
}
