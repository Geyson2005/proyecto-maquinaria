import { useState } from "react";
import { Link, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { CambiarEstadoModal } from "../../components/CambiarEstadoModal";
import { EquipoEstadoInsignia } from "../../components/EquipoEstadoInsignia";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Pestanas } from "../../components/Pestanas";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useRecurso } from "../../hooks/useRecurso";
import { obtenerEquipo } from "../../services/equipoServicio";
import type { Equipo } from "../../types/equipo";
import { formatoFechaHora } from "../../utils/formato";
import { puedeCambiarEstadoManualmente } from "../../utils/equipoEstado";
import { tieneRol } from "../../utils/permisos";
import { tarjetaClase, enlaceBotonClase } from "../../utils/estilos";
import { NoEncontradoPagina } from "../NoEncontradoPagina";
import { EquipoDisponibilidadPestana } from "./EquipoDisponibilidadPestana";
import { EquipoCalendarioPestana } from "./EquipoCalendarioPestana";
import { EquipoArchivosPestana } from "./EquipoArchivosPestana";
import { EquipoHistorialPestana } from "./EquipoHistorialPestana";
import { EquipoMantenimientoPestana } from "./EquipoMantenimientoPestana";

const PESTANAS = [
  { id: "datos", etiqueta: "Datos" },
  { id: "historial", etiqueta: "Historial" },
  { id: "disponibilidad", etiqueta: "Disponibilidad" },
  { id: "calendario", etiqueta: "Calendario" },
  { id: "adjuntos", etiqueta: "Adjuntos" },
  { id: "mantenimientos", etiqueta: "Mantenimientos" },
];

function Campo({ etiqueta, value: valor }: { etiqueta: string; value: string | null }) {
  return (
    <div>
      <dt className="text-xs text-slate-500">{etiqueta}</dt>
      <dd className="text-sm text-slate-900">
        {valor && valor !== "" ? valor : "—"}
      </dd>
    </div>
  );
}

export function EquipoDetallePagina() {
  const { id } = useParams();
  const equipoId = Number(id);
  const { usuario } = useAutenticacion();
  const esAdministrador = tieneRol(usuario, "administrador");
  const { datos, cargando, error } = useRecurso(obtenerEquipo, equipoId);

  const [pestana, establecerPestana] = useState("datos");
  const [actualizado, establecerActualizado] = useState<Equipo | null>(null);
  const [cambiando, establecerCambiando] = useState(false);
  const [aviso, establecerAviso] = useState<string | null>(null);
  const [claveHistorial, establecerClaveHistorial] = useState(0);

  if (!Number.isInteger(equipoId)) {
    return <NoEncontradoPagina />;
  }

  const equipos =
    actualizado !== null && actualizado.id === equipoId ? actualizado : datos;

  function manejarCambio(actualizado: Equipo) {
    establecerActualizado(actualizado);
    establecerCambiando(false);
    establecerClaveHistorial((actual) => actual + 1);
    establecerAviso("Estado actualizado correctamente.");
  }

  return (
    <div>
      <PaginaEncabezado
        titulo={equipos ? equipos.nombre : "Equipo"}
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Equipos", to: "/equipos" },
          { etiqueta: "Ficha" },
        ]}
        acciones={
          equipos &&
          esAdministrador && (
            <>
              {puedeCambiarEstadoManualmente(equipos.estado) && (
                <Boton variante="secundario" onClick={() => establecerCambiando(true)}>
                  Cambiar estado
                </Boton>
              )}
              <Link
                to={`/equipos/${equipos.id}/editar`}
                className={enlaceBotonClase}
              >
                Editar
              </Link>
            </>
          )
        }
      />

      {cargando && <p className="text-sm text-slate-500">Cargando equipo...</p>}
      {error && <Alerta variante="error">{error}</Alerta>}

      {aviso && (
        <div className="mb-3">
          <Alerta variante="exito" alCerrar={() => establecerAviso(null)}>
            {aviso}
          </Alerta>
        </div>
      )}

      {equipos && (
        <>
          <div className="mb-3 flex items-center gap-2">
            <EquipoEstadoInsignia
              estado={equipos.estado_efectivo}
              etiqueta={equipos.etiqueta_estado_efectivo}
            />
            <span className="text-xs text-slate-500">
              Código {equipos.codigo}
            </span>
          </div>

          <Pestanas detalles={PESTANAS} activo={pestana} alCambiar={establecerPestana} />

          <div role="tabpanel" className={`${tarjetaClase} mt-3 p-4`}>
            {pestana === "datos" && (
              <>
                <dl className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                  <Campo etiqueta="Código" value={equipos.codigo} />
                  <Campo
                    etiqueta="Categoría"
                    value={equipos.categoria?.nombre ?? null}
                  />
                  <Campo etiqueta="Marca" value={equipos.marca} />
                  <Campo etiqueta="Modelo" value={equipos.modelo} />
                  <Campo
                    etiqueta="Número de serie"
                    value={equipos.numero_serie}
                  />
                  <Campo etiqueta="Ubicación" value={equipos.ubicacion} />
                  <Campo etiqueta="Tarifa diaria" value={equipos.tarifa_diaria} />
                  <Campo etiqueta="Descripción" value={equipos.descripcion} />
                  <Campo
                    etiqueta="Registrado el"
                    value={formatoFechaHora(equipos.created_at)}
                  />
                </dl>
              </>
            )}
            {pestana === "historial" && (
              <EquipoHistorialPestana
                key={claveHistorial}
                equipoId={equipos.id}
              />
            )}
            {pestana === "disponibilidad" && (
              <EquipoDisponibilidadPestana equipoId={equipos.id} />
            )}
            {pestana === "calendario" && (
              <EquipoCalendarioPestana equipoId={equipos.id} />
            )}
            {pestana === "adjuntos" && (
              <EquipoArchivosPestana
                equipoId={equipos.id}
                puedeSubir={esAdministrador}
              />
            )}
            {pestana === "mantenimientos" && (
              <EquipoMantenimientoPestana equipoId={equipos.id} />
            )}
          </div>
        </>
      )}

      {cambiando && equipos && (
        <CambiarEstadoModal
          equipo={equipos}
          alCerrar={() => establecerCambiando(false)}
          alCambiar={manejarCambio}
        />
      )}
    </div>
  );
}
