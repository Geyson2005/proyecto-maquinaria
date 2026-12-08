import { Boton } from "./Boton";
import { Modal } from "./Modal";

interface PropiedadesConfirmacionDialogo {
  titulo: string;
  mensaje: string;
  confirmacionEtiqueta: string;
  peligro?: boolean;
  cargando?: boolean;
  alConfirmacion: () => void;
  alCancelar: () => void;
}

export function ConfirmacionDialogo({
  titulo,
  mensaje,
  confirmacionEtiqueta,
  peligro = false,
  cargando = false,
  alConfirmacion,
  alCancelar,
}: PropiedadesConfirmacionDialogo) {
  return (
    <Modal
      titulo={titulo}
      alCerrar={alCancelar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCancelar} disabled={cargando}>
            Cancelar
          </Boton>
          <Boton
            variante={peligro ? "peligro" : "principal"}
            onClick={alConfirmacion}
            cargando={cargando}
          >
            {confirmacionEtiqueta}
          </Boton>
        </>
      }
    >
      <p>{mensaje}</p>
    </Modal>
  );
}
