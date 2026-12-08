import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { DetallesEditor } from "../../components/DetallesEditor";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { IndisponibleLista } from "../../components/IndisponibleLista";
import { useConsultar } from "../../hooks/useConsultar";
import {
  listaClienteOpciones,
  type ClienteOpcionParametros,
} from "../../services/clienteBusquedaServicio";
import {
  crearAlquilerSolicitud,
  obtenerAlquilerSolicitud,
  actualizarAlquilerSolicitud,
} from "../../services/alquilerSolicitudServicio";
import type {
  ClienteReferencia,
  SolicitudFormularioValores,
  IndisponibleDetalle,
} from "../../types/alquileres";
import { obtenerIndisponible } from "../../utils/apiErrores";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import {
  vacioSolicitudValores,
  mapearServidorErrores,
  aSolicitudDatos,
  valoresDesdeSolicitud,
} from "../../utils/alquilerDatos";
import { puedeEditarSolicitud } from "../../utils/alquilerEstado";
import { validarSolicitudFormulario } from "../../utils/alquilerValidadores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const PARAMETROS_CLIENTES: ClienteOpcionParametros = { per_page: 100, esta_activo: "1" };

interface PropiedadesSolicitudFormulario {
  inicial: SolicitudFormularioValores;
  solicitudId: number | null;
  actualCliente: ClienteReferencia | null;
}

function SolicitudFormulario({
  inicial,
  solicitudId,
  actualCliente,
}: PropiedadesSolicitudFormulario) {
  const navegar = useNavigate();
  const clientes = useConsultar(listaClienteOpciones, PARAMETROS_CLIENTES);
  const [valores, establecerValores] = useState<SolicitudFormularioValores>(inicial);
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [indisponible, establecerIndisponible] = useState<IndisponibleDetalle[]>([]);
  const [guardando, establecerGuardando] = useState(false);
  const esEditar = solicitudId !== null;

  const opciones = (clientes.datos?.data ?? []).map((cliente) => ({
    id: cliente.id,
    etiqueta: `${cliente.nombre} (${cliente.numero_documento})`,
  }));

  if (
    actualCliente &&
    !opciones.some((opcion) => opcion.id === actualCliente.id)
  ) {
    opciones.push({
      id: actualCliente.id,
      etiqueta: `${actualCliente.nombre} (${actualCliente.numero_documento})`,
    });
  }

  function actualizar<K extends keyof SolicitudFormularioValores>(
    clave: K,
    valor: SolicitudFormularioValores[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);
    establecerIndisponible([]);

    const validacion = validarSolicitudFormulario(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const datos = aSolicitudDatos(valores);
      const guardado = esEditar
        ? await actualizarAlquilerSolicitud(solicitudId, datos)
        : await crearAlquilerSolicitud(datos);

      navegar(`/solicitudes-alquiler/${guardado.id}`, {
        state: {
          aviso: esEditar
            ? "Solicitud actualizada correctamente."
            : "Solicitud registrada correctamente.",
        },
      });
    } catch (error) {
      establecerIndisponible(obtenerIndisponible(error));

      const servidorErrores = obtenerCampoErrores(error);
      if (Object.keys(servidorErrores).length > 0) {
        establecerErrores(mapearServidorErrores(servidorErrores));
      } else {
        establecerFormularioError(obtenerErrorMensaje(error));
      }
      establecerGuardando(false);
    }
  }

  return (
    <form
      onSubmit={manejarEnviar}
      noValidate
      className={`${tarjetaClase} space-y-3 p-4`}
    >
      {formularioError && <Alerta variante="error">{formularioError}</Alerta>}
      <IndisponibleLista detalles={indisponible} />

      <FormularioCampo
        etiqueta="Cliente"
        htmlFor="cliente_id"
        error={errores.cliente_id}
        required
      >
        <select
          id="cliente_id"
          value={valores.cliente_id}
          onChange={(evento) => actualizar("cliente_id", evento.target.value)}
          className={campoClase(Boolean(errores.cliente_id))}
          aria-invalid={Boolean(errores.cliente_id)}
        >
          <option value="">Seleccione el cliente</option>
          {opciones.map((opcion) => (
            <option key={opcion.id} value={String(opcion.id)}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
      </FormularioCampo>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo
          etiqueta="Fecha inicial"
          htmlFor="inicio_solicitado"
          error={errores.inicio_solicitado}
          required
        >
          <input
            id="inicio_solicitado"
            type="date"
            value={valores.inicio_solicitado}
            onChange={(evento) => actualizar("inicio_solicitado", evento.target.value)}
            className={campoClase(Boolean(errores.inicio_solicitado))}
            aria-invalid={Boolean(errores.inicio_solicitado)}
          />
        </FormularioCampo>
        <FormularioCampo
          etiqueta="Fecha final"
          htmlFor="fin_solicitado"
          error={errores.fin_solicitado}
          required
        >
          <input
            id="fin_solicitado"
            type="date"
            value={valores.fin_solicitado}
            onChange={(evento) => actualizar("fin_solicitado", evento.target.value)}
            className={campoClase(Boolean(errores.fin_solicitado))}
            aria-invalid={Boolean(errores.fin_solicitado)}
          />
        </FormularioCampo>
      </div>

      <div>
        <p className="mb-1 text-sm font-medium text-slate-700">
          Equipos solicitados
        </p>
        <DetallesEditor
          detalles={valores.detalles}
          errores={errores}
          alCambiar={(detalles) => actualizar("detalles", detalles)}
        />
      </div>

      <FormularioCampo etiqueta="Observaciones" htmlFor="notas" error={errores.notas}>
        <textarea
          id="notas"
          rows={3}
          value={valores.notas}
          onChange={(evento) => actualizar("notas", evento.target.value)}
          className={campoClase(Boolean(errores.notas))}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/solicitudes-alquiler")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          {esEditar ? "Guardar cambios" : "Registrar solicitud"}
        </Boton>
      </div>
    </form>
  );
}

function CrearSolicitud() {
  const [inicial] = useState(vacioSolicitudValores);

  return (
    <div>
      <PaginaEncabezado
        titulo="Nueva solicitud"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Solicitudes", to: "/solicitudes-alquiler" },
          { etiqueta: "Nueva" },
        ]}
      />
      <SolicitudFormulario solicitudId={null} inicial={inicial} actualCliente={null} />
    </div>
  );
}

function EditarSolicitud({ id }: { id: number }) {
  const { datos, cargando, error } = useConsultar(obtenerAlquilerSolicitud, id);

  return (
    <div>
      <PaginaEncabezado
        titulo="Editar solicitud"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Solicitudes", to: "/solicitudes-alquiler" },
          { etiqueta: "Editar" },
        ]}
      />
      {cargando && !datos && (
        <p className="text-sm text-slate-500">Cargando solicitud...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}
      {datos && !puedeEditarSolicitud(datos.estado) && (
        <Alerta variante="informacion">
          Solo se pueden modificar las solicitudes pendientes.
        </Alerta>
      )}
      {datos && puedeEditarSolicitud(datos.estado) && (
        <SolicitudFormulario
          key={datos.id}
          solicitudId={datos.id}
          inicial={valoresDesdeSolicitud(datos)}
          actualCliente={datos.cliente ?? null}
        />
      )}
    </div>
  );
}

export function AlquilerSolicitudFormularioPagina() {
  const { id } = useParams();

  if (id === undefined) {
    return <CrearSolicitud />;
  }

  const solicitudId = Number(id);

  return Number.isInteger(solicitudId) ? (
    <EditarSolicitud id={solicitudId} />
  ) : (
    <NoEncontradoPagina />
  );
}
