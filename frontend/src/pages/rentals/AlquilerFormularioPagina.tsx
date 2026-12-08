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
import { crearAlquiler } from "../../services/alquilerServicio";
import { obtenerReserva } from "../../services/reservaServicio";
import type { ValoresFormularioAlquilerDirecto } from "../../types/alquilerOperaciones";
import type { IndisponibleDetalle } from "../../types/alquileres";
import { obtenerIndisponible } from "../../utils/apiErrores";
import { formatoPeriodo } from "../../utils/fechas";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { aDirectoAlquilerDatos } from "../../utils/operacionDatos";
import {
  validarMonto,
  validarAlquilerDirecto,
} from "../../utils/operacionValidadores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const PARAMETROS_CLIENTES: ClienteOpcionParametros = { per_page: 100, esta_activo: "1" };
const AYUDA_MONTO =
  "Opcional. Si lo deja vacío, se calcula con la tarifa diaria de cada equipo.";

function useFallo() {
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

function DesdeReservaFormulario({ reservaId }: { reservaId: number }) {
  const navegar = useNavigate();
  const {
    datos: reserva,
    cargando,
    error,
  } = useConsultar(obtenerReserva, reservaId);
  const [monto, establecerMonto] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [guardando, establecerGuardando] = useState(false);
  const fallo = useFallo();

  if (error) {
    return <Alerta variante="error">{error}</Alerta>;
  }

  if (cargando || reserva === null) {
    return <p className="text-sm text-slate-500">Cargando reserva...</p>;
  }

  if (reserva.estado !== "activo") {
    return (
      <Alerta variante="informacion">Solo se puede alquilar una reserva activa.</Alerta>
    );
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    fallo.restablecer();

    const mensaje = validarMonto(monto);
    establecerErrores(mensaje ? { monto_total: mensaje } : {});
    if (mensaje) {
      return;
    }

    establecerGuardando(true);
    try {
      const alquiler = await crearAlquiler({
        reserva_id: reservaId,
        monto_total:
          monto.trim() === "" ? null : Number(monto.trim().replace(",", ".")),
      });

      navegar(`/alquileres/${alquiler.id}`, {
        state: { aviso: "Alquiler registrado correctamente." },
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
          <dt className="text-xs text-slate-500">Reserva</dt>
          <dd className="text-sm text-slate-900">{reserva.codigo}</dd>
        </div>
        <div>
          <dt className="text-xs text-slate-500">Cliente</dt>
          <dd className="text-sm text-slate-900">
            {reserva.cliente?.nombre ?? "—"}
          </dd>
        </div>
        <div>
          <dt className="text-xs text-slate-500">Periodo</dt>
          <dd className="text-sm text-slate-900">
            {formatoPeriodo(reserva.fecha_inicio, reserva.fecha_fin)}
          </dd>
        </div>
      </dl>

      <div>
        <p className="mb-1 text-sm font-medium text-slate-700">
          Equipos reservados
        </p>
        <ul className="list-disc pl-5 text-sm text-slate-800">
          {(reserva.detalles ?? []).map((detalle) => (
            <li
              key={detalle.id}
            >{`${detalle.equipos?.codigo} · ${detalle.equipos?.nombre}`}</li>
          ))}
        </ul>
      </div>

      <FormularioCampo
        etiqueta="Monto total"
        htmlFor="monto_total"
        error={errores.monto_total}
        ayuda={AYUDA_MONTO}
      >
        <input
          id="monto_total"
          inputMode="decimal"
          value={monto}
          onChange={(evento) => establecerMonto(evento.target.value)}
          className={campoClase(Boolean(errores.monto_total))}
          aria-invalid={Boolean(errores.monto_total)}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2">
        <Boton
          variante="secundario"
          onClick={() => navegar(`/reservas/${reservaId}`)}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          Crear alquiler
        </Boton>
      </div>
    </form>
  );
}

function FormularioDirecto() {
  const navegar = useNavigate();
  const clientes = useConsultar(listaClienteOpciones, PARAMETROS_CLIENTES);
  const [valores, establecerValores] = useState<ValoresFormularioAlquilerDirecto>({
    cliente_id: "",
    fecha_inicio: "",
    fecha_devolucion_prevista: "",
    ids_equipos: [],
    monto_total: "",
  });
  const [buscado, establecerBuscado] = useState<{
    inicio: string;
    fin: string;
  } | null>(null);
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [guardando, establecerGuardando] = useState(false);
  const fallo = useFallo();

  function cambiarFecha(
    clave: "fecha_inicio" | "fecha_devolucion_prevista",
    valor: string,
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor, ids_equipos: [] }));
    establecerBuscado(null);
  }

  function manejarBusqueda() {
    const validacion = validarAlquilerDirecto({
      ...valores,
      cliente_id: "1",
      ids_equipos: [1],
      monto_total: "",
    });
    const fechas: CampoErrores = {};

    if (validacion.fecha_inicio) fechas.fecha_inicio = validacion.fecha_inicio;
    if (validacion.fecha_devolucion_prevista)
      fechas.fecha_devolucion_prevista = validacion.fecha_devolucion_prevista;

    establecerErrores(fechas);
    if (Object.keys(fechas).length === 0) {
      establecerBuscado({
        inicio: valores.fecha_inicio,
        fin: valores.fecha_devolucion_prevista,
      });
    }
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    fallo.restablecer();

    const validacion = validarAlquilerDirecto(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const alquiler = await crearAlquiler(aDirectoAlquilerDatos(valores));

      navegar(`/alquileres/${alquiler.id}`, {
        state: { aviso: "Alquiler registrado correctamente." },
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
          value={valores.cliente_id}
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

      <div className="grid items-start gap-3 sm:grid-cols-3">
        <FormularioCampo
          etiqueta="Fecha de inicio"
          htmlFor="fecha_inicio"
          error={errores.fecha_inicio}
          required
        >
          <input
            id="fecha_inicio"
            type="date"
            value={valores.fecha_inicio}
            onChange={(evento) => cambiarFecha("fecha_inicio", evento.target.value)}
            className={campoClase(Boolean(errores.fecha_inicio))}
            aria-invalid={Boolean(errores.fecha_inicio)}
          />
        </FormularioCampo>
        <FormularioCampo
          etiqueta="Fecha prevista de devolución"
          htmlFor="fecha_devolucion_prevista"
          error={errores.fecha_devolucion_prevista}
          required
        >
          <input
            id="fecha_devolucion_prevista"
            type="date"
            value={valores.fecha_devolucion_prevista}
            onChange={(evento) =>
              cambiarFecha("fecha_devolucion_prevista", evento.target.value)
            }
            className={campoClase(Boolean(errores.fecha_devolucion_prevista))}
            aria-invalid={Boolean(errores.fecha_devolucion_prevista)}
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
            seleccionado={valores.ids_equipos}
            alCambiar={(ids) =>
              establecerValores((actual) => ({ ...actual, ids_equipos: ids }))
            }
          />
        </div>
      )}
      {errores.ids_equipos && (
        <p className="text-xs text-red-600">{errores.ids_equipos}</p>
      )}

      <FormularioCampo
        etiqueta="Monto total"
        htmlFor="monto_total"
        error={errores.monto_total}
        ayuda={AYUDA_MONTO}
      >
        <input
          id="monto_total"
          inputMode="decimal"
          value={valores.monto_total}
          onChange={(evento) =>
            establecerValores((actual) => ({
              ...actual,
              monto_total: evento.target.value,
            }))
          }
          className={campoClase(Boolean(errores.monto_total))}
          aria-invalid={Boolean(errores.monto_total)}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/alquileres")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          Crear alquiler
        </Boton>
      </div>
    </form>
  );
}

export function AlquilerFormularioPagina() {
  const [busquedaParametros] = useSearchParams();
  const reservaParam = busquedaParametros.get("reserva") ?? busquedaParametros.get("reservation");
  const reservaId =
    reservaParam === null ? null : Number(reservaParam);

  if (reservaId !== null && !Number.isInteger(reservaId)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Nuevo alquiler"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Alquileres", to: "/alquileres" },
          { etiqueta: "Nuevo" },
        ]}
      />
      {reservaId === null ? (
        <FormularioDirecto />
      ) : (
        <>
          <p className="mb-3 text-sm text-slate-600">
            Alquiler a partir de una reserva activa.{" "}
            <Link to="/alquileres/nuevo" className="text-blue-700 hover:underline">
              Crear un alquiler directo
            </Link>
          </p>
          <DesdeReservaFormulario reservaId={reservaId} />
        </>
      )}
    </div>
  );
}
