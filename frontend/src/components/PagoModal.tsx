import { useState, type FormEvent } from "react";
import { registrarPago } from "../services/pagoServicio";
import type {
  ValoresFormularioPago,
  ResumenPagosAlquiler,
} from "../types/pagos";
import { hoyISO } from "../utils/fechas";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import { aDatosPago } from "../utils/pagoDatos";
import {
  OPCIONES_METODO_PAGO,
  metodoRequiereReferencia,
} from "../utils/pagoEstado";
import { validarPago } from "../utils/pagoValidadores";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesPagoModal {
  alquilerId: number;
  saldo: string;
  alCerrar: () => void;
  alRegistrar: (resumen: ResumenPagosAlquiler) => void;
}

export function PagoModal({
  alquilerId,
  saldo,
  alCerrar,
  alRegistrar,
}: PropiedadesPagoModal) {
  const [valores, establecerValores] = useState<ValoresFormularioPago>({
    monto: "",
    metodo: "",
    fecha_pago: hoyISO(),
    referencia: "",
    notas: "",
  });
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [errorFormulario, establecerErrorFormulario] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  function actualizarCampo<K extends keyof ValoresFormularioPago>(
    clave: K,
    valor: ValoresFormularioPago[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnvio(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerErrorFormulario(null);

    const validacion = validarPago(valores, saldo);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const resultado = await registrarPago(alquilerId, aDatosPago(valores));
      alRegistrar(resultado.resumen);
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
      titulo="Registrar pago"
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="pago-form" cargando={guardando}>
            Registrar pago
          </Boton>
        </>
      }
    >
      <form
        id="pago-form"
        onSubmit={manejarEnvio}
        noValidate
        className="space-y-3"
      >
        {errorFormulario && <Alerta variante="error">{errorFormulario}</Alerta>}

        <p className="text-sm text-slate-700">{`Saldo pendiente: ${saldo}`}</p>

        <FormularioCampo
          etiqueta="Importe"
          htmlFor="monto"
          error={errores.monto}
          required
        >
          <input
            id="monto"
            inputMode="decimal"
            value={valores.monto}
            onChange={(evento) => actualizarCampo("monto", evento.target.value)}
            className={campoClase(Boolean(errores.monto))}
            aria-invalid={Boolean(errores.monto)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Medio de pago"
          htmlFor="metodo"
          error={errores.metodo}
          required
        >
          <select
            id="metodo"
            value={valores.metodo}
            onChange={(evento) =>
              actualizarCampo(
                "metodo",
                evento.target.value as ValoresFormularioPago["metodo"],
              )
            }
            className={campoClase(Boolean(errores.metodo))}
            aria-invalid={Boolean(errores.metodo)}
          >
            <option value="">Seleccione el medio de pago</option>
            {OPCIONES_METODO_PAGO.map((opcion) => (
              <option key={opcion.value} value={opcion.value}>
                {opcion.etiqueta}
              </option>
            ))}
          </select>
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Fecha del pago"
          htmlFor="fecha_pago"
          error={errores.fecha_pago}
          required
        >
          <input
            id="fecha_pago"
            type="date"
            value={valores.fecha_pago}
            onChange={(evento) => actualizarCampo("fecha_pago", evento.target.value)}
            className={campoClase(Boolean(errores.fecha_pago))}
            aria-invalid={Boolean(errores.fecha_pago)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Referencia"
          htmlFor="referencia"
          error={errores.referencia}
          ayuda="Obligatoria en transferencias y depósitos."
          required={metodoRequiereReferencia(valores.metodo)}
        >
          <input
            id="referencia"
            value={valores.referencia}
            onChange={(evento) => actualizarCampo("referencia", evento.target.value)}
            className={campoClase(Boolean(errores.referencia))}
            aria-invalid={Boolean(errores.referencia)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Observaciones"
          htmlFor="notas_pago"
          error={errores.notas}
          ayuda="Opcional."
        >
          <textarea
            id="notas_pago"
            rows={2}
            value={valores.notas}
            onChange={(evento) => actualizarCampo("notas", evento.target.value)}
            className={campoClase(Boolean(errores.notas))}
          />
        </FormularioCampo>
      </form>
    </Modal>
  );
}
