import { useState, type FormEvent } from "react";
import { completarMantenimiento } from "../services/mantenimientoServicio";
import type { ValoresCierreMantenimiento, Mantenimiento } from "../types/mantenimiento";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import { aDatosCierre } from "../utils/mantenimientoDatos";
import { validarCierre } from "../utils/mantenimientoValidadores";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesCompletarMantenimiento {
  mantenimiento: Mantenimiento;
  alCerrar: () => void;
  alCompletar: (resultado: Mantenimiento) => void;
}

export function CompletarMantenimientoModal({
  mantenimiento,
  alCerrar,
  alCompletar,
}: PropiedadesCompletarMantenimiento) {
  const [valores, establecerValores] = useState<ValoresCierreMantenimiento>({
    notas_cierre: "",
    fecha_proximo_mantenimiento: "",
    resolver_incidencia: false,
  });
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [errorFormulario, establecerErrorFormulario] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  const esPreventivo = mantenimiento.tipo === "preventivo";

  async function manejarEnvio(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerErrorFormulario(null);

    const validacion = validarCierre(valores, mantenimiento.tipo);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      alCompletar(
        await completarMantenimiento(
          mantenimiento.id,
          aDatosCierre(valores, mantenimiento.tipo),
        ),
      );
    } catch (error) {
      const erroresServidor = obtenerCampoErrores(error);
      if (Object.keys(erroresServidor).length > 0) {
        establecerErrores(erroresServidor);
      } else {
        establecerErrorFormulario(obtenerErrorMensaje(error));
      }
      establecerGuardando(false);
    }
  }

  return (
    <Modal
      titulo="Completar mantenimiento"
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton
            type="submit"
            form="completar-mantenimiento-form"
            cargando={guardando}
          >
            Confirmar
          </Boton>
        </>
      }
    >
      <form
        id="completar-mantenimiento-form"
        onSubmit={manejarEnvio}
        noValidate
        className="space-y-3"
      >
        {errorFormulario && <Alerta variante="error">{errorFormulario}</Alerta>}

        <p className="text-xs text-slate-500">
          El equipo vuelve a Disponible solo si no tiene incidencias abiertas;
          si las tiene, el sistema le informará el motivo.
        </p>

        <FormularioCampo
          etiqueta="Notas de cierre"
          htmlFor="notas_cierre"
          error={errores.notas_cierre}
          ayuda="Opcional."
        >
          <textarea
            id="notas_cierre"
            rows={3}
            value={valores.notas_cierre}
            onChange={(evento) =>
              establecerValores((actual) => ({
                ...actual,
                notas_cierre: evento.target.value,
              }))
            }
            className={campoClase(Boolean(errores.notas_cierre))}
          />
        </FormularioCampo>

        {esPreventivo && (
          <FormularioCampo
            etiqueta="Próxima fecha programada"
            htmlFor="fecha_proximo_mantenimiento"
            error={errores.fecha_proximo_mantenimiento}
            ayuda="Opcional."
          >
            <input
              id="fecha_proximo_mantenimiento"
              type="date"
              value={valores.fecha_proximo_mantenimiento}
              onChange={(evento) =>
                establecerValores((actual) => ({
                  ...actual,
                  fecha_proximo_mantenimiento: evento.target.value,
                }))
              }
              className={campoClase(Boolean(errores.fecha_proximo_mantenimiento))}
              aria-invalid={Boolean(errores.fecha_proximo_mantenimiento)}
            />
          </FormularioCampo>
        )}

        {mantenimiento.incidencia && (
          <label className="flex items-start gap-2 text-sm text-slate-700">
            <input
              type="checkbox"
              checked={valores.resolver_incidencia}
              onChange={(evento) =>
                establecerValores((actual) => ({
                  ...actual,
                  resolver_incidencia: evento.target.checked,
                }))
              }
              className="mt-0.5"
            />
            {`Resolver también la incidencia ${mantenimiento.incidencia.codigo}`}
          </label>
        )}
      </form>
    </Modal>
  );
}
