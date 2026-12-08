import { useState } from "react";
import { Link, useLocation, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { IncidenciaEstadoInsignia } from "../../components/OperacionInsignias";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { MotivoModal } from "../../components/MotivoModal";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useConsultar } from "../../hooks/useConsultar";
import {
  obtenerIncidencia,
  resolverIncidencia,
  revisarIncidencia,
} from "../../services/incidenciaServicio";
import { obtenerErrorMensaje } from "../../utils/errores";
import { formatoFechaHora } from "../../utils/formato";
import {
  puedeResolverIncidencia,
  puedeRevisarIncidencia,
} from "../../utils/operacionEstado";
import { ROLES_GESTION_INCIDENCIAS } from "../../utils/operacionRoles";
import { tieneRol } from "../../utils/permisos";
import { tarjetaClase, enlacePequenoClase } from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

function Campo({
  etiqueta,
  valor,
}: {
  etiqueta: string;
  valor: string | null | undefined;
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

function IncidenciaDetalle({ id }: { id: number }) {
  const ubicacion = useLocation();
  const { usuario } = useAutenticacion();
  const puedeGestionar = tieneRol(usuario, ...ROLES_GESTION_INCIDENCIAS);
  const { datos, cargando, error, recargar } = useConsultar(obtenerIncidencia, id);
  const [resolviendo, establecerResolviendo] = useState(false);
  const [revisando, establecerRevisando] = useState(false);
  const [accionError, establecerAccionError] = useState<string | null>(null);
  const [aviso, establecerAviso] = useState<string | null>(
    () => (ubicacion.state as { aviso?: string } | null)?.aviso ?? null,
  );

  async function manejarRevisar() {
    establecerAccionError(null);
    establecerRevisando(true);
    try {
      await revisarIncidencia(id);
      establecerAviso("Incidencia en revisión.");
      recargar();
    } catch (errorCapturado) {
      establecerAccionError(obtenerErrorMensaje(errorCapturado));
    } finally {
      establecerRevisando(false);
    }
  }

  async function manejarResolver(notas: string) {
    await resolverIncidencia(id, notas);
    establecerResolviendo(false);
    establecerAviso(
      "Incidencia resuelta. El equipo no vuelve a Disponible de forma automática.",
    );
    recargar();
  }

  const incidencia = datos;

  return (
    <div>
      <PaginaEncabezado
        titulo={incidencia ? `Incidencia ${incidencia.codigo}` : "Incidencia"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Incidencias", to: "/incidencias" },
          { etiqueta: "Detalle" },
        ]}
        acciones={
          incidencia &&
          puedeGestionar && (
            <>
              {puedeRevisarIncidencia(incidencia.estado) && (
                <Boton
                  variante="secundario"
                  onClick={manejarRevisar}
                  cargando={revisando}
                >
                  Poner en revisión
                </Boton>
              )}
              {puedeResolverIncidencia(incidencia.estado) && (
                <Boton onClick={() => establecerResolviendo(true)}>Resolver</Boton>
              )}
            </>
          )
        }
      />

      {cargando && !incidencia && (
        <p className="text-sm text-slate-500">Cargando incidencia...</p>
      )}
      {error && <Alerta variante="error">{error}</Alerta>}
      {accionError && (
        <div className="mb-3">
          <Alerta variante="error">{accionError}</Alerta>
        </div>
      )}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {incidencia && (
        <div className={`${tarjetaClase} space-y-4 p-4`}>
          <div className="flex items-center gap-2">
            <IncidenciaEstadoInsignia
              estado={incidencia.estado}
              etiqueta={incidencia.etiqueta_estado}
            />
            {incidencia.bloquea_disponibilidad && (
              <span className="text-xs text-red-700">
                El equipo no está disponible mientras siga abierta.
              </span>
            )}
          </div>

          <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <Campo
              etiqueta="Equipo"
              valor={
                incidencia.equipos
                  ? `${incidencia.equipos.codigo} · ${incidencia.equipos.nombre}`
                  : null
              }
            />
            <Campo etiqueta="Tipo" valor={incidencia.etiqueta_tipo} />
            <Campo etiqueta="Severidad" valor={incidencia.etiqueta_gravedad} />
            <Campo
              etiqueta="Origen"
              valor={
                incidencia.origen === "devolucion"
                  ? "Devolución de un alquiler"
                  : "Registro manual"
              }
            />
            <Campo etiqueta="Registrada por" valor={incidencia.reportador?.nombre} />
            <Campo
              etiqueta="Registrada el"
              valor={formatoFechaHora(incidencia.created_at)}
            />
            {incidencia.revisado_en && (
              <Campo
                etiqueta="Puesta en revisión"
                valor={`${incidencia.revisor?.nombre ?? "—"} el ${formatoFechaHora(incidencia.revisado_en)}`}
              />
            )}
            {incidencia.resuelto_en && (
              <Campo
                etiqueta="Resuelta"
                valor={`${incidencia.responsable_resolucion?.nombre ?? "—"} el ${formatoFechaHora(incidencia.resuelto_en)}`}
              />
            )}
          </dl>

          <div>
            <h2 className="mb-1 text-sm font-semibold text-slate-900">
              Descripción
            </h2>
            <p className="whitespace-pre-line text-sm text-slate-800">
              {incidencia.descripcion}
            </p>
          </div>

          {incidencia.notas_resolucion && (
            <div>
              <h2 className="mb-1 text-sm font-semibold text-slate-900">
                Notas de la resolución
              </h2>
              <p className="whitespace-pre-line text-sm text-slate-800">
                {incidencia.notas_resolucion}
              </p>
            </div>
          )}

          {incidencia.alquiler && (
            <Link
              to={`/alquileres/${incidencia.alquiler.id}`}
              className={enlacePequenoClase}
            >
              Ver el alquiler {incidencia.alquiler.codigo}
            </Link>
          )}
        </div>
      )}

      {resolviendo && (
        <MotivoModal
          titulo="Resolver incidencia"
          etiqueta="Notas de la resolución"
          confirmacionEtiqueta="Confirmar resolución"
          required
          requeridoMensaje="Indique las notas de la resolución."
          ayuda="Resolver no devuelve el equipo a Disponible: eso se hace desde su ficha."
          alConfirmacion={manejarResolver}
          alCerrar={() => establecerResolviendo(false)}
        />
      )}
    </div>
  );
}

export function IncidenciaDetallePagina() {
  const { id } = useParams();
  const incidenciaId = Number(id);

  return Number.isInteger(incidenciaId) ? (
    <IncidenciaDetalle id={incidenciaId} />
  ) : (
    <NoEncontradoPagina />
  );
}
