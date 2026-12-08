import { useState, type FormEvent } from "react";
import { registrarDevolucion } from "../services/alquilerServicio";
import type {
  Alquiler,
  DevolucionFormularioValores,
  DevolucionLineaBorrador,
} from "../types/alquilerOperaciones";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import {
  vacioDevolucionValores,
  mapearDetalleErrores,
  seleccionadoIndices,
  aDevolucionDatos,
} from "../utils/operacionDatos";
import {
  OPCIONES_CONDICION,
  OPCIONES_RESULTADO,
  entregadoDetalles,
} from "../utils/operacionEstado";
import { validarDevolucion } from "../utils/operacionValidadores";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesDevolucionModal {
  alquiler: Alquiler;
  alCerrar: () => void;
  alRegistrar: () => void;
}

export function DevolucionModal({
  alquiler,
  alCerrar,
  alRegistrar,
}: PropiedadesDevolucionModal) {
  const [valores, establecerValores] = useState<DevolucionFormularioValores>(() =>
    vacioDevolucionValores(entregadoDetalles(alquiler)),
  );
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  function actualizarLinea(indice: number, cambios: Partial<DevolucionLineaBorrador>) {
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

    const validacion = validarDevolucion(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      await registrarDevolucion(alquiler.id, aDevolucionDatos(valores));
      alRegistrar();
    } catch (error) {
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
      titulo="Registrar devolución"
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="formulario-devolucion" cargando={guardando}>
            Confirmar devolución
          </Boton>
        </>
      }
    >
      <form
        id="formulario-devolucion"
        onSubmit={manejarEnviar}
        noValidate
        className="max-h-[65vh] space-y-3 overflow-y-auto pr-1"
      >
        {formularioError && <Alerta variante="error">{formularioError}</Alerta>}

        <FormularioCampo
          etiqueta="Fecha real de devolución"
          htmlFor="fecha_devolucion"
          error={errores.fecha_devolucion}
          required
        >
          <input
            id="fecha_devolucion"
            type="date"
            value={valores.fecha_devolucion}
            onChange={(evento) =>
              establecerValores((actual) => ({
                ...actual,
                fecha_devolucion: evento.target.value,
              }))
            }
            className={campoClase(Boolean(errores.fecha_devolucion))}
            aria-invalid={Boolean(errores.fecha_devolucion)}
          />
        </FormularioCampo>

        <div className="space-y-2">
          <p className="text-sm font-medium text-slate-700">
            Equipos devueltos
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
                  aria-label={`Devolver ${linea.codigo}`}
                />
                {`${linea.codigo} · ${linea.nombre}`}
              </label>

              {linea.seleccionado && (
                <div className="mt-2 grid gap-2">
                  <select
                    value={linea.resultado}
                    onChange={(evento) =>
                      actualizarLinea(indice, {
                        resultado: evento.target
                          .value as DevolucionLineaBorrador["resultado"],
                      })
                    }
                    aria-label={`Resultado de ${linea.codigo}`}
                    className={campoClase(Boolean(errores[`linea_${indice}`]))}
                  >
                    {OPCIONES_RESULTADO.map((opcion) => (
                      <option key={opcion.value} value={opcion.value}>
                        {opcion.etiqueta}
                      </option>
                    ))}
                  </select>
                  <select
                    value={linea.condicion}
                    onChange={(evento) =>
                      actualizarLinea(indice, {
                        condicion: evento.target
                          .value as DevolucionLineaBorrador["condicion"],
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
                    placeholder="Accesorios devueltos"
                    aria-label={`Accesorios de ${linea.codigo}`}
                    className={campoClase(false)}
                  />
                  <textarea
                    rows={2}
                    value={linea.descripcion_dano}
                    onChange={(evento) =>
                      actualizarLinea(indice, {
                        descripcion_dano: evento.target.value,
                      })
                    }
                    placeholder="Daños"
                    aria-label={`Daños de ${linea.codigo}`}
                    className={campoClase(Boolean(errores[`linea_${indice}`]))}
                  />
                  <textarea
                    rows={2}
                    value={linea.elementos_faltantes}
                    onChange={(evento) =>
                      actualizarLinea(indice, { elementos_faltantes: evento.target.value })
                    }
                    placeholder="Faltantes"
                    aria-label={`Faltantes de ${linea.codigo}`}
                    className={campoClase(Boolean(errores[`linea_${indice}`]))}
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

        <FormularioCampo etiqueta="Notas" htmlFor="return_notes" ayuda="Opcional.">
          <textarea
            id="return_notes"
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
