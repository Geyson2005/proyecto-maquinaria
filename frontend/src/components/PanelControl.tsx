import { useMemo, useState } from "react";
import { Link } from "react-router";
import { useAutenticacion } from "../hooks/useAutenticacion";
import { useConsultar } from "../hooks/useConsultar";
import { obtenerPanel } from "../services/panelServicio";
import type { Panel, ParametrosPanel } from "../types/panel";
import { formatoFecha } from "../utils/fechas";
import { tieneRol } from "../utils/permisos";
import {
  tarjetaClase,
  campoClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../utils/estilos";
import { Alerta } from "./Alerta";

function Indicador({
  etiqueta,
  value: valor,
  destino,
  peligro = false,
}: {
  etiqueta: string;
  value: number | string;
  destino?: string;
  peligro?: boolean;
}) {
  const contenido = (
    <>
      <span
        className={`block text-xl font-semibold ${peligro ? "text-red-700" : "text-slate-900"}`}
      >
        {valor}
      </span>
      <span className="block text-xs text-slate-500">{etiqueta}</span>
    </>
  );

  return destino ? (
    <Link
      to={destino}
      className="rounded border border-slate-200 p-3 hover:border-blue-300"
    >
      {contenido}
    </Link>
  ) : (
    <div className="rounded border border-slate-200 p-3">{contenido}</div>
  );
}

export function VistaPanel({ data: datos }: { data: Panel }) {
  return (
    <div className="space-y-4">
      <section aria-label="Equipos por estado" className={`${tarjetaClase} p-4`}>
        <div className="mb-2 flex items-center justify-between">
          <h2 className="text-sm font-semibold text-slate-900">
            Equipos por estado
          </h2>
          <span className="text-xs text-slate-500">{`${datos.equipos.total} equipos`}</span>
        </div>
        <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
          {datos.equipos.por_estado.map((fila) => (
            <Indicador key={fila.estado} etiqueta={fila.etiqueta} value={fila.cantidad} />
          ))}
        </div>
      </section>

      {datos.alquileres && (
        <section aria-label="Alquileres" className={`${tarjetaClase} p-4`}>
          <h2 className="mb-2 text-sm font-semibold text-slate-900">
            Alquileres
          </h2>
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <Indicador
              etiqueta="Pendientes de entrega"
              value={datos.alquileres.pendiente_entrega}
              destino="/alquileres?estado_seguimiento=pendiente"
            />
            <Indicador
              etiqueta="Activos"
              value={datos.alquileres.activo}
              destino="/alquileres?estado_seguimiento=activo"
            />
            <Indicador
              etiqueta="Próximos a vencer"
              value={datos.alquileres.proximo_vencer}
              destino="/alquileres?estado_seguimiento=proximo_vencer"
            />
            <Indicador
              etiqueta="Vencidos"
              value={datos.alquileres.atrasado}
              destino="/alquileres?estado_seguimiento=atrasado"
              peligro={datos.alquileres.atrasado > 0}
            />
          </div>
        </section>
      )}

      {datos.pagos && (
        <section aria-label="Pagos y saldos" className={`${tarjetaClase} p-4`}>
          <h2 className="mb-2 text-sm font-semibold text-slate-900">
            Pagos y saldos
          </h2>
          <div className="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <Indicador
              etiqueta="Por cobrar"
              value={datos.pagos.total_por_cobrar}
              peligro={datos.pagos.alquileres_con_saldo > 0}
            />
            <Indicador
              etiqueta="Alquileres con saldo"
              value={datos.pagos.alquileres_con_saldo}
            />
            <Indicador
              etiqueta="Cobrado en el periodo"
              value={datos.pagos.cobrado_en_periodo}
              destino="/pagos"
            />
            <Indicador
              etiqueta="Pagos del periodo"
              value={datos.pagos.pagos_en_periodo}
              destino="/pagos"
            />
          </div>

          {datos.pagos.pendientes.length === 0 ? (
            <p className="mt-3 text-sm text-slate-600">
              No hay saldos pendientes.
            </p>
          ) : (
            <div className="mt-3 overflow-x-auto">
              <table className="min-w-full divide-y divide-slate-200 text-sm">
                <thead className="bg-slate-50">
                  <tr>
                    <th className={claseEncabezado}>Alquiler</th>
                    <th className={claseEncabezado}>Cliente</th>
                    <th className={claseEncabezado}>Total</th>
                    <th className={claseEncabezado}>Pagado</th>
                    <th className={claseEncabezado}>Saldo</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {datos.pagos.pendientes.map((fila) => (
                    <tr key={fila.alquiler_id}>
                      <td className={claseCelda}>
                        <Link
                          to={`/alquileres/${fila.alquiler_id}`}
                          className={enlacePequenoClase}
                        >
                          {fila.codigo}
                        </Link>
                      </td>
                      <td className={claseCelda}>{fila.cliente}</td>
                      <td className={claseCelda}>{fila.monto_total}</td>
                      <td className={claseCelda}>{fila.total_pagado}</td>
                      <td className={`${claseCelda} font-medium`}>
                        {fila.saldo}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </section>
      )}

      {datos.mantenimiento && (
        <section aria-label="Mantenimientos" className={`${tarjetaClase} p-4`}>
          <h2 className="mb-2 text-sm font-semibold text-slate-900">
            Mantenimientos
          </h2>
          <div className="grid grid-cols-3 gap-3">
            <Indicador
              etiqueta="Programados"
              value={datos.mantenimiento.programado}
              destino="/mantenimientos?estado=programado"
            />
            <Indicador
              etiqueta="En curso"
              value={datos.mantenimiento.en_curso}
              destino="/mantenimientos?estado=en_curso"
            />
            <Indicador
              etiqueta="Incidencias abiertas"
              value={datos.mantenimiento.incidencias_abiertas}
              destino="/incidencias"
              peligro={datos.mantenimiento.incidencias_abiertas > 0}
            />
          </div>

          <h3 className="mb-1 mt-3 text-xs font-semibold uppercase text-slate-500">
            Pendientes
          </h3>
          {datos.mantenimiento.activo.length === 0 ? (
            <p className="text-sm text-slate-600">
              No hay mantenimientos pendientes.
            </p>
          ) : (
            <ul className="space-y-1 text-sm">
              {datos.mantenimiento.activo.map((detalle) => (
                <li key={detalle.id} className="flex flex-wrap items-center gap-2">
                  <Link
                    to={`/mantenimientos/${detalle.id}`}
                    className={enlacePequenoClase}
                  >
                    {detalle.codigo}
                  </Link>
                  <span>{`${detalle.equipos.codigo} · ${detalle.etiqueta_tipo} · ${detalle.etiqueta_estado}`}</span>
                  <span className="text-xs text-slate-500">{`desde ${formatoFecha(detalle.fecha_inicio)}`}</span>
                </li>
              ))}
            </ul>
          )}

          <h3 className="mb-1 mt-3 text-xs font-semibold uppercase text-slate-500">
            Próximos preventivos (30 días)
          </h3>
          {datos.mantenimiento.proximos.length === 0 ? (
            <p className="text-sm text-slate-600">
              No hay mantenimientos preventivos próximos.
            </p>
          ) : (
            <ul className="space-y-1 text-sm">
              {datos.mantenimiento.proximos.map((detalle) => (
                <li
                  key={detalle.equipo_id}
                >{`${detalle.codigo} · ${detalle.nombre}: ${formatoFecha(detalle.fecha_proximo_mantenimiento)}`}</li>
              ))}
            </ul>
          )}
        </section>
      )}
    </div>
  );
}

export function PanelControl() {
  const { usuario } = useAutenticacion();
  const [desde, establecerDesde] = useState("");
  const [hasta, establecerHasta] = useState("");

  const invalido = desde !== "" && hasta !== "" && hasta < desde;
  const parametros = useMemo<ParametrosPanel>(
    () => ({ desde: invalido ? "" : desde, hasta: invalido ? "" : hasta }),
    [desde, hasta, invalido],
  );
  const { datos, cargando, error } = useConsultar(obtenerPanel, parametros);

  return (
    <div className="space-y-3" aria-label="Panel de control" role="region">
      {tieneRol(usuario, "administrador", "encargado_alquileres") && (
        <div className="flex flex-wrap items-end gap-3">
          <label className="text-xs text-slate-600">
            Periodo desde
            <input
              type="date"
              value={desde}
              onChange={(evento) => establecerDesde(evento.target.value)}
              className={`${campoClase(false)} mt-1`}
            />
          </label>
          <label className="text-xs text-slate-600">
            Periodo hasta
            <input
              type="date"
              value={hasta}
              onChange={(evento) => establecerHasta(evento.target.value)}
              className={`${campoClase(false)} mt-1`}
            />
          </label>
          {invalido && (
            <p className="text-xs text-red-600">
              La fecha final no puede ser anterior a la inicial.
            </p>
          )}
          {datos && (
            <p className="text-xs text-slate-500">{`Cobrado del ${formatoFecha(datos.periodo.desde)} al ${formatoFecha(datos.periodo.hasta)}`}</p>
          )}
        </div>
      )}

      {error && <Alerta variante="error">{error}</Alerta>}
      {cargando && !datos && (
        <p className="text-sm text-slate-500">Cargando panel...</p>
      )}
      {datos && <VistaPanel data={datos} />}
    </div>
  );
}
