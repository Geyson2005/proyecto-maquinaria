import { useState, type FormEvent } from "react";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { Modal } from "../../components/Modal";
import { crearCategoria, actualizarCategoria } from "../../services/categoriaServicio";
import type { Categoria } from "../../types/categorias";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { campoClase } from "../../utils/estilos";
import { validarCategoriaFormulario, type CampoErrores } from "../../utils/validadores";

interface PropiedadesCategoriaFormularioModal {
  categoria: Categoria | null;
  onClose: () => void;
  alGuardar: (mensaje: string) => void;
}

export function CategoriaFormularioModal({
  categoria,
  onClose: alCerrar,
  alGuardar,
}: PropiedadesCategoriaFormularioModal) {
  const [nombre, establecerNombre] = useState(categoria?.nombre ?? "");
  const [descripcion, establecerDescripcion] = useState(categoria?.descripcion ?? "");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);
  const esEditar = categoria !== null;

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const validacion = validarCategoriaFormulario(nombre);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const datos = { nombre: nombre.trim(), descripcion: descripcion.trim() };

      if (categoria === null) {
        await crearCategoria(datos);
      } else {
        await actualizarCategoria(categoria.id, datos);
      }

      alGuardar(
        esEditar
          ? "Categoría actualizada correctamente."
          : "Categoría creada correctamente.",
      );
    } catch (error) {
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
      titulo={esEditar ? "Editar categoría" : "Nueva categoría"}
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="formulario-categoria" cargando={guardando}>
            {esEditar ? "Guardar cambios" : "Crear categoría"}
          </Boton>
        </>
      }
    >
      <form
        id="formulario-categoria"
        onSubmit={manejarEnviar}
        noValidate
        className="space-y-3"
      >
        {formularioError && <Alerta variante="error">{formularioError}</Alerta>}

        <FormularioCampo
          etiqueta="Nombre"
          htmlFor="category-name"
          error={errores.nombre}
          required
        >
          <input
            id="category-name"
            value={nombre}
            onChange={(evento) => establecerNombre(evento.target.value)}
            className={campoClase(Boolean(errores.nombre))}
            aria-invalid={Boolean(errores.nombre)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Descripción"
          htmlFor="category-description"
          error={errores.descripcion}
        >
          <textarea
            id="category-description"
            rows={3}
            value={descripcion}
            onChange={(evento) => establecerDescripcion(evento.target.value)}
            className={campoClase(Boolean(errores.descripcion))}
          />
        </FormularioCampo>
      </form>
    </Modal>
  );
}
