import { useMemo, useState } from "react";
import { Link } from "react-router";
import { Alerta } from "../../components/Alerta";
import { MantenimientoEstadoInsignia } from "../../components/MantenimientoInsignias";
import { Paginacion } from "../../components/Paginacion";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { useConsultar } from "../../hooks/useConsultar";
import { listarMantenimientosEquipo } from "../../services/mantenimientoServicio";
import type { ParametrosMantenimientoEquipo } from "../../types/mantenimiento";
import { formatoFecha } from "../../utils/fechas";
import { ROLES_GESTION_MANTENIMIENTO } from "../../utils/mantenimientoRoles";
import { periodoMantenimiento } from "../../utils/mantenimientoEstado";
import { tieneRol } from "../../utils/permisos";
import {
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 10;

export function EquipoMantenimientoPestana({
  equipoId,
}: {
  equipoId: number;
}) {
  const { usuario } = useAutenticacion();
  const [pagina, establecerPagina] = useState(1);
  const parametros = useMemo<ParametrosMantenimientoEquipo>(
    () => ({ equipoId, page: pagina, per_page: POR_PAGINA }),
    [equipoId, pagina],
  );
  const { datos, cargando, error } = useConsultar(listarMantenimientosEquipo, parametros);

  return (
    <div className="space-y-3">
      <div className="flex flex-wrap items-center justify-between gap-2">
        <p className="text-sm text-slate-700">
          {datos?.fecha_proximo_mantenimiento
            ? `Próxima fecha programada: ${formatoFecha(datos.fecha_proximo_mantenimiento)}`
            : "Sin próxima fecha programada."}
        </p>
        {tieneRol(usuario, ...ROLES_GESTION_MANTENIMIENTO) && (
          <Link
            to={`/mantenimientos/nuevo?equipos=${equipoId}`}
            className={enlaceBotonClase}
          >
            Registrar mantenimiento
          </Link>
        )}
      </div>

      {error && <Alerta variante="error">{error}</Alerta>}
      {cargando && !datos && (
        <p className="text-sm text-slate-500">Cargando mantenimientos...</p>
      )}

      {datos && datos.data.length === 0 && (
        <p className="text-sm text-slate-600">
          El equipo no tiene mantenimientos registrados.
        </p>
      )}

      {datos && datos.data.length > 0 && (
        <>
          <div className="overflow-x-auto">
            <table className="min-w-full divide-y divide-slate-200 text-sm">
              <thead className="bg-slate-50">
                <tr>
                  <th className={claseEncabezado}>Código</th>
                  <th className={claseEncabezado}>Tipo</th>
                  <th className={claseEncabezado}>Periodo</th>
                  <th className={claseEncabezado}>Responsable</th>
                  <th className={claseEncabezado}>Estado</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {datos.data.map((fila) => (
                  <tr key={fila.id}>
                    <td className={claseCelda}>
                      <Link
                        to={`/mantenimientos/${fila.id}`}
                        className={enlacePequenoClase}
                      >
                        {fila.codigo}
                      </Link>
                    </td>
                    <td className={claseCelda}>{fila.etiqueta_tipo}</td>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {periodoMantenimiento(fila)}
                    </td>
                    <td className={claseCelda}>{fila.tecnico?.nombre ?? "—"}</td>
                    <td className={claseCelda}>
                      <MantenimientoEstadoInsignia
                        estado={fila.estado}
                        etiqueta={fila.etiqueta_estado}
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Paginacion
            meta={datos.meta}
            alPaginaCambiar={establecerPagina}
            disabled={cargando}
          />
        </>
      )}
    </div>
  );
}
