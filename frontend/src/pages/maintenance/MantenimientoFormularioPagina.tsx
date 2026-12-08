import { useMemo, useState, type FormEvent } from "react";
import { useNavigate, useSearchParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useConsultar } from "../../hooks/useConsultar";
import { listaEquipo } from "../../services/equipoServicio";
import { listaIncidencias } from "../../services/incidenciaServicio";
import { crearMantenimiento } from "../../services/mantenimientoServicio";
import { listaUsuarios } from "../../services/usuarioServicio";
import type { EquipoListaParametros } from "../../types/equipo";
import type { IncidenciaListaParametros } from "../../types/alquilerOperaciones";
import type {
  ConflictoMantenimiento,
  ValoresFormularioMantenimiento,
} from "../../types/mantenimiento";
import type { UsuarioListaParametros } from "../../types/usuarios";
import { formatoFecha, formatoPeriodo } from "../../utils/fechas";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { obtenerConflictos } from "../../utils/mantenimientoErrores";
import { aDatosMantenimiento } from "../../utils/mantenimientoDatos";
import {
  OPCIONES_TIPO_MANTENIMIENTO,
  esTipoMantenimiento,
} from "../../utils/mantenimientoEstado";
import { validarMantenimiento } from "../../utils/mantenimientoValidadores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";

const PARAMETROS_EQUIPOS: EquipoListaParametros = { page: 1, per_page: 100 };
const PARAMETROS_TECNICOS: UsuarioListaParametros = {
  page: 1,
  per_page: 100,
  rol: "tecnico_mantenimiento",
  esta_activo: "1",
};

function SelectorResponsable({
  value: valor,
  onChange: alCambiar,
  idPropio,
  nombrePropio,
  error,
}: {
  value: string;
  onChange: (valor: string) => void;
  idPropio: number;
  nombrePropio: string;
  error?: string;
}) {
  const tecnicos = useConsultar(listaUsuarios, PARAMETROS_TECNICOS);
  const otros = (tecnicos.datos?.data ?? []).filter(
    (tecnico) => tecnico.id !== idPropio,
  );

  return (
    <FormularioCampo
      etiqueta="Responsable"
      htmlFor="tecnico_id"
      error={error}
      required
    >
      <select
        id="tecnico_id"
        value={valor}
        onChange={(evento) => alCambiar(evento.target.value)}
        className={campoClase(Boolean(error))}
        aria-invalid={Boolean(error)}
      >
        <option value="">Seleccione el responsable</option>
        <option value={String(idPropio)}>{`Yo (${nombrePropio})`}</option>
        {otros.map((tecnico) => (
          <option key={tecnico.id} value={String(tecnico.id)}>
            {tecnico.nombre}
          </option>
        ))}
      </select>
    </FormularioCampo>
  );
}

function SelectorIncidencia({
  equipoId,
  value: valor,
  onChange: alCambiar,
}: {
  equipoId: string;
  value: string;
  onChange: (valor: string) => void;
}) {
  const parametros = useMemo<IncidenciaListaParametros>(
    () => ({ page: 1, per_page: 100, equipo_id: equipoId }),
    [equipoId],
  );
  const { datos } = useConsultar(listaIncidencias, parametros);
  const pendientes = (datos?.data ?? []).filter(
    (incidencia) => incidencia.estado !== "resuelta",
  );

  if (pendientes.length === 0) {
    return null;
  }

  return (
    <FormularioCampo
      etiqueta="Incidencia vinculada"
      htmlFor="incidencia_id"
      ayuda="Opcional. Al completar podrá resolverla."
    >
      <select
        id="incidencia_id"
        value={valor}
        onChange={(evento) => alCambiar(evento.target.value)}
        className={campoClase(false)}
      >
        <option value="">Sin incidencia</option>
        {pendientes.map((incidencia) => (
          <option key={incidencia.id} value={String(incidencia.id)}>
            {`${incidencia.codigo} · ${incidencia.etiqueta_tipo}`}
          </option>
        ))}
      </select>
    </FormularioCampo>
  );
}

export function MantenimientoFormularioPagina() {
  const navegar = useNavigate();
  const { usuario } = useAutenticacion();
  const [parametrosBusqueda] = useSearchParams();
  const esAdministrador = usuario?.rol === "administrador";
  const equipos = useConsultar(listaEquipo, PARAMETROS_EQUIPOS);

  const tipoInicial = parametrosBusqueda.get("tipo");
  const [valores, establecerValores] = useState<ValoresFormularioMantenimiento>(() => ({
    equipo_id: parametrosBusqueda.get("equipos") ?? "",
    tipo: esTipoMantenimiento(tipoInicial) ? tipoInicial : "",
    fecha_inicio: "",
    fecha_fin: "",
    descripcion: "",
    notas: "",
    tecnico_id: usuario ? String(usuario.id) : "",
    incidencia_id: parametrosBusqueda.get("incidencia") ?? "",
  }));
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [errorFormulario, establecerErrorFormulario] = useState<string | null>(null);
  const [conflictos, establecerConflictos] = useState<ConflictoMantenimiento[]>([]);
  const [guardando, establecerGuardando] = useState(false);

  function actualizarCampo<K extends keyof ValoresFormularioMantenimiento>(
    clave: K,
    valor: ValoresFormularioMantenimiento[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnvio(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerErrorFormulario(null);
    establecerConflictos([]);

    const validacion = validarMantenimiento(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const mantenimiento = await crearMantenimiento(aDatosMantenimiento(valores));

      navegar(`/mantenimientos/${mantenimiento.id}`, {
        state: { aviso: "Mantenimiento registrado correctamente." },
      });
    } catch (error) {
      establecerConflictos(obtenerConflictos(error));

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
    <div>
      <PaginaEncabezado
        titulo="Registrar mantenimiento"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Mantenimientos", to: "/mantenimientos" },
          { etiqueta: "Nuevo" },
        ]}
      />

      <form
        onSubmit={manejarEnvio}
        noValidate
        className={`${tarjetaClase} space-y-3 p-4`}
      >
        {errorFormulario && <Alerta variante="error">{errorFormulario}</Alerta>}

        {conflictos.length > 0 && (
          <div className="rounded border border-red-200 bg-red-50 p-3 text-sm text-red-800">
            <p className="mb-1 font-medium">El periodo se cruza con:</p>
            <ul className="lista-disc pl-5">
              {conflictos.map((conflicto, index) => (
                <li key={index}>
                  {conflicto.hasta
                    ? `${conflicto.etiqueta}: ${formatoPeriodo(conflicto.desde, conflicto.hasta)}`
                    : `${conflicto.etiqueta}: desde ${formatoFecha(conflicto.desde)}`}
                </li>
              ))}
            </ul>
          </div>
        )}

        <FormularioCampo
          etiqueta="Equipo"
          htmlFor="equipo_id"
          error={errores.equipo_id}
          required
        >
          <select
            id="equipo_id"
            value={valores.equipo_id}
            onChange={(evento) => actualizarCampo("equipo_id", evento.target.value)}
            className={campoClase(Boolean(errores.equipo_id))}
            aria-invalid={Boolean(errores.equipo_id)}
          >
            <option value="">Seleccione el equipo</option>
            {equipos.datos?.data.map((fila) => (
              <option key={fila.id} value={String(fila.id)}>
                {`${fila.codigo} · ${fila.nombre}`}
              </option>
            ))}
          </select>
        </FormularioCampo>

        <div className="grid gap-3 sm:grid-cols-3">
          <FormularioCampo etiqueta="Tipo" htmlFor="tipo" error={errores.tipo} required>
            <select
              id="tipo"
              value={valores.tipo}
              onChange={(evento) =>
                actualizarCampo(
                  "tipo",
                  evento.target.value as ValoresFormularioMantenimiento["tipo"],
                )
              }
              className={campoClase(Boolean(errores.tipo))}
              aria-invalid={Boolean(errores.tipo)}
            >
              <option value="">Seleccione el tipo</option>
              {OPCIONES_TIPO_MANTENIMIENTO.map((opcion) => (
                <option key={opcion.value} value={opcion.value}>
                  {opcion.etiqueta}
                </option>
              ))}
            </select>
          </FormularioCampo>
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
              onChange={(evento) => actualizarCampo("fecha_inicio", evento.target.value)}
              className={campoClase(Boolean(errores.fecha_inicio))}
              aria-invalid={Boolean(errores.fecha_inicio)}
            />
          </FormularioCampo>
          <FormularioCampo
            etiqueta="Fecha de fin"
            htmlFor="fecha_fin"
            error={errores.fecha_fin}
            ayuda="Opcional: sin fecha de fin el equipo queda bloqueado hacia adelante."
          >
            <input
              id="fecha_fin"
              type="date"
              value={valores.fecha_fin}
              onChange={(evento) => actualizarCampo("fecha_fin", evento.target.value)}
              className={campoClase(Boolean(errores.fecha_fin))}
              aria-invalid={Boolean(errores.fecha_fin)}
            />
          </FormularioCampo>
        </div>

        {esAdministrador && usuario ? (
          <SelectorResponsable
            value={valores.tecnico_id}
            onChange={(valor) => actualizarCampo("tecnico_id", valor)}
            idPropio={usuario.id}
            nombrePropio={usuario.nombre}
            error={errores.tecnico_id}
          />
        ) : (
          <p className="text-sm text-slate-700">{`Responsable: ${usuario?.nombre ?? "—"}`}</p>
        )}
        {!esAdministrador && errores.tecnico_id && (
          <p className="text-xs text-red-600">{errores.tecnico_id}</p>
        )}

        {valores.tipo === "correctivo" && valores.equipo_id !== "" && (
          <SelectorIncidencia
            equipoId={valores.equipo_id}
            value={valores.incidencia_id}
            onChange={(valor) => actualizarCampo("incidencia_id", valor)}
          />
        )}

        <FormularioCampo
          etiqueta="Descripción"
          htmlFor="descripcion"
          error={errores.descripcion}
          required
        >
          <textarea
            id="descripcion"
            rows={3}
            value={valores.descripcion}
            onChange={(evento) => actualizarCampo("descripcion", evento.target.value)}
            className={campoClase(Boolean(errores.descripcion))}
            aria-invalid={Boolean(errores.descripcion)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Observaciones"
          htmlFor="notas"
          error={errores.notas}
          ayuda="Opcional."
        >
          <textarea
            id="notas"
            rows={2}
            value={valores.notas}
            onChange={(evento) => actualizarCampo("notas", evento.target.value)}
            className={campoClase(Boolean(errores.notas))}
          />
        </FormularioCampo>

        <div className="flex justify-end gap-2 pt-2">
          <Boton
            variante="secundario"
            onClick={() => navegar("/mantenimientos")}
            disabled={guardando}
          >
            Cancelar
          </Boton>
          <Boton type="submit" cargando={guardando}>
            Registrar mantenimiento
          </Boton>
        </div>
      </form>
    </div>
  );
}
