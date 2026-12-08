import { useState, type FormEvent } from "react";
import { Link, useNavigate, useSearchParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { EquipoSelector } from "../../components/EquipoSelector";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { IndisponibleLista } from "../../components/IndisponibleLista";
import { useConsultar } from "../../hooks/useConsultar";
import {
  listaClienteOpciones,
  type ClienteOpcionParametros,
} from "../../services/clienteBusquedaServicio";
import { obtenerAlquilerSolicitud } from "../../services/alquilerSolicitudServicio";
import { crearReserva } from "../../services/reservaServicio";
import type { IndisponibleDetalle } from "../../types/alquileres";
import { obtenerIndisponible } from "../../utils/apiErrores";
import { formatoPeriodo } from "../../utils/fechas";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { puedeReservar } from "../../utils/alquilerEstado";
import {
  validarCategoriaSeleccion,
  validarReservaFechas,
  validarReservaFormulario,
} from "../../utils/alquilerValidadores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const PARAMETROS_CLIENTES: ClienteOpcionParametros = { per_page: 100, esta_activo: "1" };

function useGestionFallo() {
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [indisponible, establecerIndisponible] = useState<IndisponibleDetalle[]>([]);

  function restablecer() {
    establecerFormularioError(null);
    establecerIndisponible([]);
  }


  function manejar(error: unknown): CampoErrores | null {
    establecerIndisponible(obtenerIndisponible(error));

    const servidorErrores = obtenerCampoErrores(error);
    if (Object.keys(servidorErrores).length > 0) {
      return servidorErrores;
    }

    establecerFormularioError(obtenerErrorMensaje(error));

    return null;
  }

  return { formularioError, indisponible, restablecer, manejar };
}

function DesdeSolicitudFormulario({ solicitudId }: { solicitudId: number }) {
  const navegar = useNavigate();
  const {
    datos: solicitud,
    cargando,
    error,
  } = useConsultar(obtenerAlquilerSolicitud, solicitudId);
  const [seleccionados, establecerSeleccionados] = useState<Record<number, number[]>>({});
  const [venceEn, establecerVenceEn] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [guardando, establecerGuardando] = useState(false);
  const fallo = useGestionFallo();

  if (error) {
    return <Alerta variante="error">{error}</Alerta>;
  }

  if (cargando || solicitud === null) {
    return <p className="text-sm text-slate-500">Cargando solicitud...</p>;
  }

  if (solicitud.estado !== "aprobada") {
    return (
      <Alerta variante="informacion">
        Solo se puede reservar una solicitud aprobada.
      </Alerta>
    );
  }

  if (!puedeReservar(solicitud)) {
    return (
      <Alerta variante="informacion">La solicitud ya tiene una reserva vigente.</Alerta>
    );
  }

  const detalles = solicitud.detalles ?? [];
  const concreto = detalles.filter((detalle) => detalle.equipos !== null);
  const categoriaDetalles = detalles.filter((detalle) => detalle.categoria !== null);

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    fallo.restablecer();

    const validacion: CampoErrores = {};
    for (const detalle of categoriaDetalles) {
      const mensaje = validarCategoriaSeleccion(
        detalle.categoria?.nombre ?? "",
        detalle.cantidad,
        (seleccionados[detalle.categoria_id ?? 0] ?? []).length,
      );
      if (mensaje) {
        validacion[`category_${detalle.categoria_id}`] = mensaje;
      }
    }

    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const created = await crearReserva({
        solicitud_alquiler_id: solicitudId,
        ids_equipos: Object.values(seleccionados).flat(),
        vence_en: venceEn === "" ? null : venceEn,
      });

      navegar(`/reservas/${created.id}`, {
        state: { aviso: "Reserva creada correctamente." },
      });
    } catch (errorCapturado) {
      const servidorErrores = fallo.manejar(errorCapturado);
      if (servidorErrores) {
        establecerErrores(servidorErrores);
      }
      establecerGuardando(false);
    }
  }

  return (
    <form
      onSubmit={manejarEnviar}
      noValidate
      className={`${tarjetaClase} space-y-4 p-4`}
    >
      {fallo.formularioError && <Alerta variante="error">{fallo.formularioError}</Alerta>}
      <IndisponibleLista detalles={fallo.indisponible} />

      <dl className="grid gap-3 sm:grid-cols-3">
        <div>
          <dt className="text-xs text-slate-500">Solicitud</dt>
          <dd className="text-sm text-slate-900">{solicitud.codigo}</dd>
        </div>
        <div>
          <dt className="text-xs text-slate-500">Cliente</dt>
          <dd className="text-sm text-slate-900">
            {solicitud.cliente?.nombre ?? "—"}
          </dd>
        </div>
        <div>
          <dt className="text-xs text-slate-500">Periodo</dt>
          <dd className="text-sm text-slate-900">
            {formatoPeriodo(solicitud.inicio_solicitado, solicitud.fin_solicitado)}
          </dd>
        </div>
      </dl>

      {concreto.length > 0 && (
        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">
            Equipos de la solicitud
          </p>
          <ul className="list-disc pl-5 text-sm text-slate-800">
            {concreto.map((detalle) => (
              <li
                key={detalle.id}
              >{`${detalle.equipos?.codigo} · ${detalle.equipos?.nombre}`}</li>
            ))}
          </ul>
        </div>
      )}

      {categoriaDetalles.map((detalle) => (
        <div key={detalle.id}>
          <p className="mb-1 text-sm font-medium text-slate-700">
            {`Categoría ${detalle.categoria?.nombre}: elija ${detalle.cantidad} equipo(s)`}
          </p>
          <EquipoSelector
            inicio={solicitud.inicio_solicitado}
            fin={solicitud.fin_solicitado}
            categoriaId={detalle.categoria_id ?? undefined}
            seleccionado={seleccionados[detalle.categoria_id ?? 0] ?? []}
            max={detalle.cantidad}
            alCambiar={(ids) =>
              establecerSeleccionados((actual) => ({
                ...actual,
                [detalle.categoria_id ?? 0]: ids,
              }))
            }
          />
          {errores[`category_${detalle.categoria_id}`] && (
            <p className="mt-1 text-xs text-red-600">
              {errores[`category_${detalle.categoria_id}`]}
            </p>
          )}
        </div>
      ))}

      {errores.ids_equipos && (
        <p className="text-xs text-red-600">{errores.ids_equipos}</p>
      )}

      <FormularioCampo
        etiqueta="Vence el"
        htmlFor="vence_en"
        error={errores.vence_en}
        ayuda="Opcional. Pasada esa fecha la reserva vence."
      >
        <input
          id="vence_en"
          type="datetime-local"
          value={venceEn}
          onChange={(evento) => establecerVenceEn(evento.target.value)}
          className={campoClase(Boolean(errores.vence_en))}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2">
        <Boton
          variante="secundario"
          onClick={() => navegar(`/solicitudes-alquiler/${solicitudId}`)}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          Crear reserva
        </Boton>
      </div>
    </form>
  );
}

function FormularioDirecto() {
  const navegar = useNavigate();
  const clientes = useConsultar(listaClienteOpciones, PARAMETROS_CLIENTES);
  const [clienteId, establecerClienteId] = useState("");
  const [inicio, establecerInicio] = useState("");
  const [fin, establecerFin] = useState("");
  const [buscado, establecerBuscado] = useState<{
    inicio: string;
    fin: string;
  } | null>(null);
  const [seleccionado, establecerSeleccionado] = useState<number[]>([]);
  const [venceEn, establecerVenceEn] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [guardando, establecerGuardando] = useState(false);
  const fallo = useGestionFallo();

  function cambiarFecha(asignar: (valor: string) => void, valor: string) {
    asignar(valor);
    establecerBuscado(null);
    establecerSeleccionado([]);
  }

  function manejarBusqueda() {
    const validacion = validarReservaFechas(inicio, fin);
    establecerErrores(validacion);
    if (Object.keys(validacion).length === 0) {
      establecerBuscado({ inicio, fin });
    }
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    fallo.restablecer();

    const validacion = validarReservaFormulario({
      cliente_id: clienteId,
      fecha_inicio: inicio,
      fecha_fin: fin,
      ids_equipos: seleccionado,
    });
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const created = await crearReserva({
        cliente_id: Number(clienteId),
        fecha_inicio: inicio,
        fecha_fin: fin,
        ids_equipos: seleccionado,
        vence_en: venceEn === "" ? null : venceEn,
      });

      navegar(`/reservas/${created.id}`, {
        state: { aviso: "Reserva creada correctamente." },
      });
    } catch (errorCapturado) {
      const servidorErrores = fallo.manejar(errorCapturado);
      if (servidorErrores) {
        establecerErrores(servidorErrores);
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
      {fallo.formularioError && <Alerta variante="error">{fallo.formularioError}</Alerta>}
      <IndisponibleLista detalles={fallo.indisponible} />

      <FormularioCampo
        etiqueta="Cliente"
        htmlFor="cliente_id"
        error={errores.cliente_id}
        required
      >
        <select
          id="cliente_id"
          value={clienteId}
          onChange={(evento) => establecerClienteId(evento.target.value)}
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

      <div className="grid items-start gap-3 sm:grid-cols-3">
        <FormularioCampo
          etiqueta="Fecha inicial"
          htmlFor="fecha_inicio"
          error={errores.fecha_inicio}
          required
        >
          <input
            id="fecha_inicio"
            type="date"
            value={inicio}
            onChange={(evento) => cambiarFecha(establecerInicio, evento.target.value)}
            className={campoClase(Boolean(errores.fecha_inicio))}
            aria-invalid={Boolean(errores.fecha_inicio)}
          />
        </FormularioCampo>
        <FormularioCampo
          etiqueta="Fecha final"
          htmlFor="fecha_fin"
          error={errores.fecha_fin}
          required
        >
          <input
            id="fecha_fin"
            type="date"
            value={fin}
            onChange={(evento) => cambiarFecha(establecerFin, evento.target.value)}
            className={campoClase(Boolean(errores.fecha_fin))}
            aria-invalid={Boolean(errores.fecha_fin)}
          />
        </FormularioCampo>
        <div className="sm:pt-6">
          <Boton variante="secundario" onClick={manejarBusqueda}>
            Buscar equipos disponibles
          </Boton>
        </div>
      </div>

      {buscado && (
        <div>
          <p className="mb-1 text-sm font-medium text-slate-700">
            Equipos disponibles en el periodo
          </p>
          <EquipoSelector
            inicio={buscado.inicio}
            fin={buscado.fin}
            seleccionado={seleccionado}
            alCambiar={establecerSeleccionado}
          />
        </div>
      )}
      {errores.ids_equipos && (
        <p className="text-xs text-red-600">{errores.ids_equipos}</p>
      )}

      <FormularioCampo
        etiqueta="Vence el"
        htmlFor="vence_en"
        error={errores.vence_en}
        ayuda="Opcional. Pasada esa fecha la reserva vence."
      >
        <input
          id="vence_en"
          type="datetime-local"
          value={venceEn}
          onChange={(evento) => establecerVenceEn(evento.target.value)}
          className={campoClase(Boolean(errores.vence_en))}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/reservas")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          Crear reserva
        </Boton>
      </div>
    </form>
  );
}

export function ReservaFormularioPagina() {
  const [busquedaParametros] = useSearchParams();
  const solicitudParam = busquedaParametros.get("solicitud") ?? busquedaParametros.get("request");

  const solicitudId = solicitudParam === null ? null : Number(solicitudParam);

  if (solicitudId !== null && !Number.isInteger(solicitudId)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Nueva reserva"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Reservas", to: "/reservas" },
          { etiqueta: "Nueva" },
        ]}
      />
      {solicitudId === null ? (
        <FormularioDirecto />
      ) : (
        <>
          <p className="mb-3 text-sm text-slate-600">
            Reserva a partir de una solicitud aprobada.{" "}
            <Link
              to="/reservas/nuevo"
              className="text-blue-700 hover:underline"
            >
              Crear una reserva directa
            </Link>
          </p>
          <DesdeSolicitudFormulario solicitudId={solicitudId} />
        </>
      )}
    </div>
  );
}
