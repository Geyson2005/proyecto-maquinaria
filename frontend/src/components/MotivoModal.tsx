import { useState, type FormEvent } from "react";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import { validarMotivo } from "../utils/alquilerValidadores";
import { campoClase } from "../utils/estilos";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

interface PropiedadesMotivoModal {
  titulo: string;
  etiqueta: string;
  confirmacionEtiqueta: string;
  required: boolean;
  requeridoMensaje?: string;
  ayuda?: string;

  alConfirmacion: (motivo: string) => Promise<void>;
  alCerrar: () => void;
}

export function MotivoModal({
  titulo,
  etiqueta,
  confirmacionEtiqueta,
  required: requerido,
  requeridoMensaje = "Debe indicar el motivo.",
  ayuda,
  alConfirmacion,
  alCerrar,
}: PropiedadesMotivoModal) {
  const [motivo, establecerMotivo] = useState("");
  const [error, establecerError] = useState<string | null>(null);
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const mensaje = validarMotivo(motivo, requerido, requeridoMensaje);
    establecerError(mensaje);
    if (mensaje !== null) {
      return;
    }

    establecerGuardando(true);
    try {
      await alConfirmacion(motivo.trim());
    } catch (errorCapturado) {
      const servidorErrores = obtenerCampoErrores(errorCapturado);
      if (servidorErrores.motivo) {
        establecerError(servidorErrores.motivo);
      } else {
        establecerFormularioError(obtenerErrorMensaje(errorCapturado));
      }
      establecerGuardando(false);
    }
  }

  return (
    <Modal
      titulo={titulo}
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="formulario-motivo" cargando={guardando}>
            {confirmacionEtiqueta}
          </Boton>
        </>
      }
    >
      <form
        id="formulario-motivo"
        onSubmit={manejarEnviar}
        noValidate
        className="space-y-3"
      >
        {formularioError && <Alerta variante="error">{formularioError}</Alerta>}
        <FormularioCampo
          etiqueta={etiqueta}
          htmlFor="reason-text"
          error={error ?? undefined}
          ayuda={ayuda}
          required={requerido}
        >
          <textarea
            id="reason-text"
            rows={3}
            value={motivo}
            onChange={(evento) => establecerMotivo(evento.target.value)}
            className={campoClase(Boolean(error))}
            aria-invalid={Boolean(error)}
          />
        </FormularioCampo>
      </form>
    </Modal>
  );
}
