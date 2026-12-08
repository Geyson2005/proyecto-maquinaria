import { useState, type FormEvent } from "react";
import { useConsultar } from "../hooks/useConsultar";
import {
  listaClienteOpciones,
  type ClienteOpcionParametros,
} from "../services/clienteBusquedaServicio";
import { vincularClienteSolicitud } from "../services/alquilerSolicitudServicio";
import type { AlquilerSolicitud } from "../types/alquileres";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../utils/errores";
import {
  TIPOS_DOCUMENTO_VINCULACION,
  prepararVinculacion,
  validarVinculacion,
  type ValoresVinculacion,
} from "../utils/vincularCliente";
import { campoClase } from "../utils/estilos";
import type { CampoErrores } from "../utils/validadores";
import { Alerta } from "./Alerta";
import { Boton } from "./Boton";
import { FormularioCampo } from "./FormularioCampo";
import { Modal } from "./Modal";

const PARAMETROS_CLIENTES: ClienteOpcionParametros = { per_page: 100, esta_activo: "1" };

interface PropiedadesVincularClienteModal {
  solicitud: AlquilerSolicitud;
  alCerrar: () => void;
  alVincular: (creado: boolean) => void;
}

export function VincularClienteModal({
  solicitud,
  alCerrar,
  alVincular,
}: PropiedadesVincularClienteModal) {
  const clientes = useConsultar(listaClienteOpciones, PARAMETROS_CLIENTES);
  const prospecto = solicitud.prospecto;

  const coincidencia = prospecto?.documento
    ? (clientes.datos?.data.find(
        (cliente) =>
          cliente.numero_documento.toLowerCase() ===
          prospecto.documento?.toLowerCase(),
      ) ?? null)
    : null;

  const [valores, establecerValores] = useState<ValoresVinculacion>({
    modo: "existente",
    cliente_id: "",
    tipo_documento: "",
  });
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [errorFormulario, establecerErrorFormulario] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  // Si ya existe un cliente con el mismo documento, se sugiere vincularlo.
  const seleccionado =
    valores.cliente_id !== ""
      ? valores.cliente_id
      : coincidencia
        ? String(coincidencia.id)
        : "";

  async function manejarEnvio(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerErrorFormulario(null);

    const actual = { ...valores, cliente_id: seleccionado };
    const validacion = validarVinculacion(
      actual,
      prospecto?.documento ?? null,
      coincidencia?.nombre ?? null,
    );
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      await vincularClienteSolicitud(solicitud.id, prepararVinculacion(actual));
      alVincular(actual.modo === "nuevo");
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
      titulo="Vincular cliente"
      alCerrar={alCerrar}
      pie={
        <>
          <Boton variante="secundario" onClick={alCerrar} disabled={guardando}>
            Cancelar
          </Boton>
          <Boton type="submit" form="vincular-cliente-formulario" cargando={guardando}>
            Vincular
          </Boton>
        </>
      }
    >
      <form
        id="vincular-cliente-formulario"
        onSubmit={manejarEnvio}
        noValidate
        className="space-y-3"
      >
        {errorFormulario && <Alerta variante="error">{errorFormulario}</Alerta>}

        {prospecto && (
          <div className="rounded border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
            <p className="font-medium text-slate-900">{prospecto.nombre}</p>
            <p>{`Documento: ${prospecto.documento ?? "—"}`}</p>
            <p>{`Teléfono: ${prospecto.telefono ?? "—"}`}</p>
            <p>{`Correo: ${prospecto.email ?? "—"}`}</p>
          </div>
        )}

        {coincidencia && (
          <Alerta variante="informacion">{`Ya existe un cliente con el mismo documento: ${coincidencia.nombre}. Le recomendamos vincularlo.`}</Alerta>
        )}

        <fieldset className="space-y-2">
          <legend className="text-sm font-medium text-slate-700">
            ¿Qué desea hacer?
          </legend>
          <label className="flex items-center gap-2 text-sm text-slate-700">
            <input
              type="radio"
              name="modo"
              checked={valores.modo === "existente"}
              onChange={() =>
                establecerValores((actual) => ({ ...actual, modo: "existente" }))
              }
            />
            Vincular un cliente registrado
          </label>
          <label className="flex items-center gap-2 text-sm text-slate-700">
            <input
              type="radio"
              name="modo"
              checked={valores.modo === "nuevo"}
              onChange={() =>
                establecerValores((actual) => ({ ...actual, modo: "nuevo" }))
              }
            />
            Crear un cliente con los datos del solicitante
          </label>
        </fieldset>

        {valores.modo === "existente" ? (
          <FormularioCampo
            etiqueta="Cliente"
            htmlFor="vincular_cliente_id"
            error={errores.cliente_id}
            required
          >
            <select
              id="vincular_cliente_id"
              value={seleccionado}
              onChange={(evento) =>
                establecerValores((actual) => ({
                  ...actual,
                  cliente_id: evento.target.value,
                }))
              }
              className={campoClase(Boolean(errores.cliente_id))}
              aria-invalid={Boolean(errores.cliente_id)}
            >
              <option value="">Seleccione el cliente</option>
              {clientes.datos?.data.map((cliente) => (
                <option key={cliente.id} value={String(cliente.id)}>
                  {`${cliente.nombre} (${cliente.numero_documento})`}
                </option>
              ))}
            </select>
          </FormularioCampo>
        ) : (
          <FormularioCampo
            etiqueta="Tipo de documento"
            htmlFor="vincular_tipo_documento"
            error={
              errores.tipo_documento ??
              errores.numero_documento ??
              errores.crear_cliente
            }
            required
          >
            <select
              id="vincular_tipo_documento"
              value={valores.tipo_documento}
              onChange={(evento) =>
                establecerValores((actual) => ({
                  ...actual,
                  tipo_documento: evento.target.value,
                }))
              }
              className={campoClase(
                Boolean(errores.tipo_documento ?? errores.numero_documento),
              )}
              aria-invalid={Boolean(
                errores.tipo_documento ?? errores.numero_documento,
              )}
            >
              <option value="">Seleccione el tipo de documento</option>
              {TIPOS_DOCUMENTO_VINCULACION.map((opcion) => (
                <option key={opcion.valor} value={opcion.valor}>
                  {opcion.etiqueta}
                </option>
              ))}
            </select>
          </FormularioCampo>
        )}
      </form>
    </Modal>
  );
}
