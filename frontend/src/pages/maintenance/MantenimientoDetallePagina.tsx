import { useState } from "react";
import { Link, useLocation, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { CompletarMantenimientoModal } from "../../components/CompletarMantenimientoModal";
import { MantenimientoEstadoInsignia } from "../../components/MantenimientoInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { MotivoModal } from "../../components/MotivoModal";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useConsultar } from "../../hooks/useConsultar";
import {
  cancelarMantenimiento,
  obtenerMantenimiento,
  iniciarMantenimiento,
} from "../../services/mantenimientoServicio";
import type { Mantenimiento } from "../../types/mantenimiento";
import { formatoFecha } from "../../utils/fechas";
import { obtenerErrorMensaje } from "../../utils/errores";
import { formatoFechaHora } from "../../utils/formato";
import { ROLES_GESTION_MANTENIMIENTO } from "../../utils/mantenimientoRoles";
import {
  puedeCancelarMantenimiento,
  puedeCompletarMantenimiento,
  puedeIniciarMantenimiento,
  periodoMantenimiento,
} from "../../utils/mantenimientoEstado";
import { tieneRol } from "../../utils/permisos";
import { tarjetaClase, enlacePequenoClase } from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

function Campo({
  etiqueta,
  value: valor,
}: {
  etiqueta: string;
  value: string | null | undefined;
}) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{etiqueta}</dt>
      <dd className="text-sm text-slate-900">
        {valor && valor !== "" ? valor : "—"}
      </dd>
    </div>
  );
}

function DetalleMantenimiento({ id }: { id: number }) {
  const ubicacion = useLocation();
  const { usuario } = useAutenticacion();
  const gestiona = tieneRol(usuario, ...ROLES_GESTION_MANTENIMIENTO);
  const { datos, cargando, error, recargar } = useConsultar(obtenerMantenimiento, id);
  const [modal, establecerModal] = useState<"completar" | "cancelar" | null>(null);
  const [iniciando, establecerIniciando] = useState(false);
  const [errorAccion, establecerErrorAccion] = useState<string | null>(null);
  const [resultado, establecerResultado] = useState<Mantenimiento | null>(null);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  async function manejarInicio() {
    establecerErrorAccion(null);
    establecerIniciando(true);
    try {
      await iniciarMantenimiento(id);
      establecerAviso("Mantenimiento iniciado. El equipo pasó a Mantenimiento.");
      recargar();
    } catch (err) {
      establecerErrorAccion(obtenerErrorMensaje(err));
    } finally {
      establecerIniciando(false);
    }
  }

  async function manejarCancelacion(motivo: string) {
    await cancelarMantenimiento(id, motivo);
    establecerModal(null);
    establecerAviso("Mantenimiento cancelado. El periodo quedó libre.");
    recargar();
  }

  function manejarCierre(completado: Mantenimiento) {
    establecerModal(null);
    establecerResultado(completado);
    establecerAviso("Mantenimiento completado.");
    recargar();
  }

  const mantenimiento = datos;
  const bloqueado = resultado !== null && resultado.equipo_liberado === false;

  return (
    <div>
      <PaginaEncabezado
        titulo={
          mantenimiento ? `Mantenimiento ${mantenimiento.codigo}` : "Mantenimiento"
        }
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Mantenimientos", to: "/mantenimientos" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          mantenimiento &&
          gestiona && (
            <>
              {puedeIniciarMantenimiento(mantenimiento.estado) && (
                <Boton onClick={manejarInicio} cargando={iniciando}>
                  Iniciar
                </Boton>
              )}
              {puedeCompletarMantenimiento(mantenimiento.estado) && (
                <Boton onClick={() => establecerModal("completar")}>Completar</Boton>
              )}
              {puedeCancelarMantenimiento(mantenimiento.estado) && (
                <Boton variante="secundario" onClick={() => establecerModal("cancelar")}>
                  Cancelar mantenimiento
                </Boton>
              )}
            </>
          )
        }
      />

      {cargando && !mantenimiento && (
        <p className="text-sm text-slate-500">Cargando mantenimiento...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}
      {errorAccion && (
        <div className="mb-3">
          <Alerta variante="error">{errorAccion}</Alerta>
        </div>
      )}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {bloqueado && (
        <div className="mb-3">
          <Alerta variante="informacion">
            {`El mantenimiento se completó, pero el equipo sigue en Mantenimiento porque tiene incidencias abiertas: ${(
              resultado.incidencias_bloqueantes ?? []
            )
              .map((incidencia) => `${incidencia.codigo} (${incidencia.estado})`)
              .join(", ")}.`}
          </Alerta>
        </div>
      )}

      {mantenimiento && (
        <div className={`${tarjetaClase} space-y-4 p-4`}>
          <div className="flex items-center gap-2">
            <MantenimientoEstadoInsignia
              estado={mantenimiento.estado}
              etiqueta={mantenimiento.etiqueta_estado}
            />
            <span className="text-xs text-slate-500">
              {mantenimiento.etiqueta_tipo}
            </span>
          </div>

          <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Campo
              etiqueta="Equipo"
              value={
                mantenimiento.equipos
                  ? `${mantenimiento.equipos.codigo} · ${mantenimiento.equipos.nombre}`
                  : null
              }
            />
            <Campo etiqueta="Periodo" value={periodoMantenimiento(mantenimiento)} />
            <Campo etiqueta="Responsable" value={mantenimiento.tecnico?.nombre} />
            <Campo
              etiqueta="Registrado el"
              value={formatoFechaHora(mantenimiento.created_at)}
            />
            {mantenimiento.iniciado_en && (
              <Campo
                etiqueta="Iniciado el"
                value={formatoFechaHora(mantenimiento.iniciado_en)}
              />
            )}
            {mantenimiento.completado_en && (
              <Campo
                etiqueta="Completado el"
                value={formatoFechaHora(mantenimiento.completado_en)}
              />
            )}
            {mantenimiento.fecha_proximo_mantenimiento && (
              <Campo
                etiqueta="Próxima fecha programada"
                value={formatoFecha(mantenimiento.fecha_proximo_mantenimiento)}
              />
            )}
            {mantenimiento.cancelado_en && (
              <Campo
                etiqueta="Motivo de la cancelación"
                value={mantenimiento.motivo_cancelacion}
              />
            )}
          </dl>

          <div>
            <h2 className="mb-1 text-sm font-semibold text-slate-900">
              Descripción
            </h2>
            <p className="whitespace-pre-line text-sm text-slate-800">
              {mantenimiento.descripcion}
            </p>
          </div>

          {mantenimiento.notas && (
            <div>
              <h2 className="mb-1 text-sm font-semibold text-slate-900">
                Observaciones
              </h2>
              <p className="whitespace-pre-line text-sm text-slate-800">
                {mantenimiento.notas}
              </p>
            </div>
          )}

          {mantenimiento.notas_cierre && (
            <div>
              <h2 className="mb-1 text-sm font-semibold text-slate-900">
                Notas de cierre
              </h2>
              <p className="whitespace-pre-line text-sm text-slate-800">
                {mantenimiento.notas_cierre}
              </p>
            </div>
          )}

          <div className="flex flex-wrap gap-4">
            {mantenimiento.equipos && (
              <Link
                to={`/equipos/${mantenimiento.equipos.id}`}
                className={enlacePequenoClase}
              >
                Ver el equipo
              </Link>
            )}
            {mantenimiento.incidencia && (
              <Link
                to={`/incidencias/${mantenimiento.incidencia.id}`}
                className={enlacePequenoClase}
              >
                {`Ver la incidencia ${mantenimiento.incidencia.codigo}`}
              </Link>
            )}
          </div>
        </div>
      )}

      {modal === "completar" && mantenimiento && (
        <CompletarMantenimientoModal
          mantenimiento={mantenimiento}
          alCerrar={() => establecerModal(null)}
          alCompletar={manejarCierre}
        />
      )}

      {modal === "cancelar" && (
        <MotivoModal
          titulo="Cancelar mantenimiento"
          etiqueta="Motivo de la cancelación"
          confirmacionEtiqueta="Confirmar cancelación"
          required
          requeridoMensaje="Debe indicar el motivo de la cancelación."
          ayuda="Solo se cancela un mantenimiento programado; el periodo vuelve a quedar libre."
          alConfirmacion={manejarCancelacion}
          alCerrar={() => establecerModal(null)}
        />
      )}
    </div>
  );
}

export function MantenimientoDetallePagina() {
  const { id } = useParams();
  const mantenimientoId = Number(id);

  return Number.isInteger(mantenimientoId) ? (
    <DetalleMantenimiento id={mantenimientoId} />
  ) : (
    <NoEncontradoPagina />
  );
}
