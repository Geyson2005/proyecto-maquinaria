import { useState, type FormEvent } from "react";
import { registrarEntrega } from "../services/alquilerServicio";
import type {
  EntregaFormularioValores,
  EntregaLineaBorrador,
  DetalleNoEntregable,
  Alquiler,
} from "../types/alquilerOperaciones";
import { obtenerNoEntregable } from "../utils/apiErrores";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import {
  mapearDetalleErrores,
  seleccionadoIndices,
  aEntregaDatos,
  vacioEntregaValores,
} from "../utils/operacionDatos";
import { OPCIONES_CONDICION, pendienteDetalles } from "../utils/operacionEstado";
import { validarEntrega } from "../utils/operacionValidadores";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesEntregaModal {
  alquiler: Alquiler;
  alCerrar: () => void;
  alRegistrar: () => void;
}

export function EntregaModal({
  alquiler,
  alCerrar,
  alRegistrar,
}: PropiedadesEntregaModal) {
  const [valores, establecerValores] = useState<EntregaFormularioValores>(() =>
    vacioEntregaValores(pendienteDetalles(alquiler)),
  );
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [noEntregable, establecerNoEntregable] = useState<DetalleNoEntregable[]>(
    [],
  );
  const [guardando, establecerGuardando] = useState(false);

  function actualizarLinea(indice: number, cambios: Partial<EntregaLineaBorrador>) {
    establecerValores((actual) => ({
      ...actual,
      lineas: actual.lineas.map((linea, posicion) =>
        posicion === indice ? { ...linea, ...cambios } : linea,
      ),
    }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);
    establecerNoEntregable([]);

    const validacion = validarEntrega(valores, undefined, alquiler.fecha_inicio);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      await registrarEntrega(alquiler.id, aEntregaDatos(valores));
      alRegistrar();
    } catch (error) {
      establecerNoEntregable(obtenerNoEntregable(error));

      const servidorErrores = obtenerCampoErrores(error);
      if (Object.keys(servidorErrores).length > 0) {
        establecerErrores(mapearDetalleErrores(servidorErrores, seleccionadoIndices(valores.lineas)));
      } else {
        establecerFormularioError(obtenerErrorMensaje(error));
      }
      establecerGuardando(false);
    }
  }

  return (
    <Modal
      titulo="Registrar entrega"
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="formulario-entrega" cargando={guardando}>
            Confirmar entrega
          </Boton>
        </>
      }
    >
      <form
        id="formulario-entrega"
        onSubmit={manejarEnviar}
        noValidate
        className="max-h-[65vh] space-y-3 overflow-y-auto pr-1"
      >
        {formularioError && <Alerta variante="error">{formularioError}</Alerta>}

        {noEntregable.length > 0 && (
          <div className="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            <p className="mb-1 font-medium">
              Equipos que no se pueden entregar:
            </p>
            <ul className="list-disc pl-5">
              {noEntregable.map((detalle) => (
                <li
                  key={detalle.equipo_id}
                >{`${detalle.codigo} · ${detalle.nombre}: ${detalle.motivo}`}</li>
              ))}
            </ul>
          </div>
        )}

        <FormularioCampo
          etiqueta="Fecha de entrega"
          htmlFor="fecha_entrega"
          error={errores.fecha_entrega}
          required
        >
          <input
            id="fecha_entrega"
            type="date"
            value={valores.fecha_entrega}
            onChange={(evento) =>
              establecerValores((actual) => ({
                ...actual,
                fecha_entrega: evento.target.value,
              }))
            }
            className={campoClase(Boolean(errores.fecha_entrega))}
            aria-invalid={Boolean(errores.fecha_entrega)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Recibe"
          htmlFor="nombre_receptor"
          error={errores.nombre_receptor}
          ayuda="Opcional."
        >
          <input
            id="nombre_receptor"
            value={valores.nombre_receptor}
            onChange={(evento) =>
              establecerValores((actual) => ({
                ...actual,
                nombre_receptor: evento.target.value,
              }))
            }
            className={campoClase(Boolean(errores.nombre_receptor))}
          />
        </FormularioCampo>

        <div className="space-y-2">
          <p className="text-sm font-medium text-slate-700">
            Equipos a entregar
          </p>
          {errores.detalles && (
            <p className="text-xs text-red-600">{errores.detalles}</p>
          )}

          {valores.lineas.map((linea, indice) => (
            <fieldset
              key={linea.equipo_id}
              className="rounded border border-slate-200 p-2"
            >
              <label className="flex items-center gap-2 text-sm font-medium text-slate-800">
                <input
                  type="checkbox"
                  checked={linea.seleccionado}
                  onChange={(evento) =>
                    actualizarLinea(indice, { seleccionado: evento.target.checked })
                  }
                  aria-label={`Entregar ${linea.codigo}`}
                />
                {`${linea.codigo} · ${linea.nombre}`}
              </label>

              {linea.seleccionado && (
                <div className="mt-2 grid gap-2">
                  <select
                    value={linea.condicion}
                    onChange={(evento) =>
                      actualizarLinea(indice, {
                        condicion: evento.target
                          .value as EntregaLineaBorrador["condicion"],
                      })
                    }
                    aria-label={`Condición de ${linea.codigo}`}
                    className={campoClase(false)}
                  >
                    {OPCIONES_CONDICION.map((opcion) => (
                      <option key={opcion.value} value={opcion.value}>
                        {opcion.etiqueta}
                      </option>
                    ))}
                  </select>
                  <input
                    value={linea.accesorios}
                    onChange={(evento) =>
                      actualizarLinea(indice, { accesorios: evento.target.value })
                    }
                    placeholder="Accesorios entregados"
                    aria-label={`Accesorios de ${linea.codigo}`}
                    className={campoClase(false)}
                  />
                  <input
                    value={linea.observaciones}
                    onChange={(evento) =>
                      actualizarLinea(indice, { observaciones: evento.target.value })
                    }
                    placeholder="Observaciones"
                    aria-label={`Observaciones de ${linea.codigo}`}
                    className={campoClase(false)}
                  />
                </div>
              )}

              {errores[`linea_${indice}`] && (
                <p className="mt-1 text-xs text-red-600">
                  {errores[`linea_${indice}`]}
                </p>
              )}
            </fieldset>
          ))}
        </div>

        <FormularioCampo etiqueta="Notas" htmlFor="delivery_notes" ayuda="Opcional.">
          <textarea
            id="delivery_notes"
            rows={2}
            value={valores.notas}
            onChange={(evento) =>
              establecerValores((actual) => ({
                ...actual,
                notas: evento.target.value,
              }))
            }
            className={campoClase(false)}
          />
        </FormularioCampo>
      </form>
    </Modal>
  );
}
