import { useMemo, useState } from "react";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import { listaAuditoriaRegistros } from "../../services/auditoriaServicio";
import type { AuditoriaListaParametros, AuditoriaRegistro } from "../../types/auditoria";
import { camposAuditoriaEnEspanol, formatoFechaHora } from "../../utils/formato";
import { tarjetaClase, campoClase, claseCelda, claseEncabezado } from "../../utils/estilos";

const POR_PAGINA = 20;

function CeldaCambios({ registro }: { registro: AuditoriaRegistro }) {
  if (!registro.valores_anteriores && !registro.valores_nuevos) {
    return <span className="text-slate-400">—</span>;
  }

  return (
    <details>
      <summary className="cursor-pointer text-blue-700">Ver cambios</summary>
      <pre className="mt-1 max-w-md overflow-x-auto rounded bg-slate-50 p-2 text-xs text-slate-700">
        {JSON.stringify(
          {
            anterior: camposAuditoriaEnEspanol(registro.valores_anteriores),
            nuevo: camposAuditoriaEnEspanol(registro.valores_nuevos),
          },
          null,
          2,
        )}
      </pre>
    </details>
  );
}

export function AuditoriaRegistrosPagina() {
  const [accion, establecerAccion] = useState("");
  const [entidadTipo, establecerEntidadTipo] = useState("");
  const [usuarioId, establecerUsuarioId] = useState("");
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerA] = useState("");
  const [pagina, establecerPagina] = useState(1);

  const diferidoAccion = useValorDiferido(accion);
  const diferidoEntidad = useValorDiferido(entidadTipo);
  const diferidoUsuario = useValorDiferido(usuarioId);

  const parametros = useMemo<AuditoriaListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      accion: diferidoAccion.trim(),
      tipo_entidad: diferidoEntidad.trim(),
      usuario_id: diferidoUsuario.trim(),
      desde,
      hasta,
    }),
    [pagina, diferidoAccion, diferidoEntidad, diferidoUsuario, desde, hasta],
  );

  const { datos, cargando, error } = useLista(listaAuditoriaRegistros, parametros);
  const filas = datos?.data ?? [];

  function alFiltro(asignar: (valor: string) => void, valor: string) {
    asignar(valor);
    establecerPagina(1);
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Auditoría"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Auditoría" }]}
      />

      <div className="mb-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
        <input
          value={accion}
          onChange={(evento) => alFiltro(establecerAccion, evento.target.value)}
          aria-label="Filtrar por acción"
          className={campoClase(false)}
        />
        <input
          value={entidadTipo}
          onChange={(evento) => alFiltro(establecerEntidadTipo, evento.target.value)}
          aria-label="Filtrar por entidad"
          className={campoClase(false)}
        />
        <input
          type="number"
          min={1}
          value={usuarioId}
          onChange={(evento) => alFiltro(establecerUsuarioId, evento.target.value)}
          aria-label="Filtrar por usuario"
          className={campoClase(false)}
        />
        <input
          type="date"
          value={desde}
          onChange={(evento) => alFiltro(establecerDesde, evento.target.value)}
          aria-label="Fecha inicial"
          className={campoClase(false)}
        />
        <input
          type="date"
          value={hasta}
          onChange={(evento) => alFiltro(establecerA, evento.target.value)}
          aria-label="Fecha final"
          className={campoClase(false)}
        />
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Fecha</th>
                <th className={claseEncabezado}>Usuario</th>
                <th className={claseEncabezado}>Acción</th>
                <th className={claseEncabezado}>Entidad</th>
                <th className={claseEncabezado}>ID</th>
                <th className={claseEncabezado}>IP</th>
                <th className={claseEncabezado}>Detalle</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={7} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>Cargando registros...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={7}>
                  No se encontraron registros.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((registro) => (
                  <tr key={registro.id}>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      {formatoFechaHora(registro.created_at)}
                    </td>
                    <td className={claseCelda}>{registro.usuario?.nombre ?? "Sistema"}</td>
                    <td className={claseCelda}>{registro.accion}</td>
                    <td className={claseCelda}>{registro.tipo_entidad}</td>
                    <td className={claseCelda}>{registro.entidad_id ?? "—"}</td>
                    <td className={claseCelda}>{registro.ip ?? "—"}</td>
                    <td className={claseCelda}>
                      <CeldaCambios registro={registro} />
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
        {datos && (
          <Paginacion
            meta={datos.meta}
            alPaginaCambiar={establecerPagina}
            disabled={cargando}
          />
        )}
      </div>
    </div>
  );
}
