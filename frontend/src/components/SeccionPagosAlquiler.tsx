import { useState } from "react";
import { useAutenticacion } from "../hooks/useAutenticacion";
import { anularPago } from "../services/pagoServicio";
import type { DetallePagoAlquiler, AlquilerConPagos } from "../types/pagos";
import { formatoFecha } from "../utils/fechas";
import { tieneSaldo } from "../utils/pagoEstado";
import { tieneRol } from "../utils/permisos";
import { ROLES_ALQUILERES } from "../utils/alquilerRoles";
import { tarjetaClase, claseCelda, claseEncabezado } from "../utils/estilos";
import { Boton } from "./Boton";
import { CobranzaInsignia, PagoEstadoInsignia } from "./MantenimientoInsignias";
import { PagoModal } from "./PagoModal";
import { MotivoModal } from "./MotivoModal";

interface PropiedadesSeccionPagos {
  alquiler: AlquilerConPagos;
  alCambiar: (mensaje: string) => void;
}

export function SeccionPagosAlquiler({
  alquiler,
  alCambiar,
}: PropiedadesSeccionPagos) {
  const { usuario } = useAutenticacion();
  const [registrando, establecerRegistrando] = useState(false);
  const [anulando, establecerAnulando] = useState<DetallePagoAlquiler | null>(null);

  const puedeRegistrar = tieneRol(usuario, ...ROLES_ALQUILERES) && tieneSaldo(alquiler);
  const puedeAnular = tieneRol(usuario, "administrador");
  const pagos = alquiler.pagos ?? [];

  async function manejarAnulacion(motivo: string) {
    if (anulando === null) {
      return;
    }

    await anularPago(anulando.id, motivo);
    establecerAnulando(null);
    alCambiar("Pago anulado. El saldo se recalculó.");
  }

  return (
    <section aria-label="Pagos del alquiler" className={`${tarjetaClase} p-4`}>
      <div className="mb-3 flex flex-wrap items-center gap-3">
        <h2 className="text-sm font-semibold text-slate-900">Pagos</h2>
        {alquiler.estado_cobranza && (
          <CobranzaInsignia
            estado={alquiler.estado_cobranza}
            etiqueta={alquiler.etiqueta_cobranza}
          />
        )}
        {puedeRegistrar && (
          <Boton className="ml-auto" onClick={() => establecerRegistrando(true)}>
            Registrar pago
          </Boton>
        )}
      </div>

      <dl className="mb-3 grid gap-3 sm:grid-cols-2">
        <div>
          <dt className="text-xs text-slate-500">Total pagado</dt>
          <dd className="text-sm text-slate-900">{alquiler.total_pagado}</dd>
        </div>
        <div>
          <dt className="text-xs text-slate-500">Saldo pendiente</dt>
          <dd className="text-sm font-medium text-slate-900">
            {alquiler.saldo}
          </dd>
        </div>
      </dl>

      {pagos.length === 0 ? (
        <p className="text-sm text-slate-600">Aún no se registraron pagos.</p>
      ) : (
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Código</th>
                <th className={claseEncabezado}>Fecha</th>
                <th className={claseEncabezado}>Medio</th>
                <th className={claseEncabezado}>Referencia</th>
                <th className={claseEncabezado}>Importe</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {pagos.map((pago) => (
                <tr
                  key={pago.id}
                  className={
                    pago.estado === "anulado" ? "text-slate-500" : undefined
                  }
                >
                  <td className={claseCelda}>{pago.codigo}</td>
                  <td className={claseCelda}>{formatoFecha(pago.fecha_pago)}</td>
                  <td className={claseCelda}>{pago.etiqueta_metodo}</td>
                  <td className={claseCelda}>{pago.referencia ?? "—"}</td>
                  <td className={claseCelda}>{pago.monto}</td>
                  <td className={claseCelda}>
                    <PagoEstadoInsignia
                      estado={pago.estado}
                      etiqueta={pago.etiqueta_estado}
                    />
                    {pago.motivo_anulacion && (
                      <p className="mt-1 text-xs">{`Motivo: ${pago.motivo_anulacion}`}</p>
                    )}
                  </td>
                  <td className={claseCelda}>
                    {puedeAnular && pago.estado === "vigente" && (
                      <Boton
                        variante="secundario"
                        onClick={() => establecerAnulando(pago)}
                        aria-label={`Anular ${pago.codigo}`}
                      >
                        Anular
                      </Boton>
                    )}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      )}

      {registrando && (
        <PagoModal
          alquilerId={alquiler.id}
          saldo={alquiler.saldo ?? "0.00"}
          alCerrar={() => establecerRegistrando(false)}
          alRegistrar={() => {
            establecerRegistrando(false);
            alCambiar("Pago registrado correctamente.");
          }}
        />
      )}

      {anulando && (
        <MotivoModal
          titulo="Anular pago"
          etiqueta="Motivo de la anulación"
          confirmacionEtiqueta="Confirmar anulación"
          required
          requeridoMensaje="Debe indicar el motivo de la anulación."
          ayuda="El pago se conserva como anulado y el saldo se recalcula."
          alConfirmacion={manejarAnulacion}
          alCerrar={() => establecerAnulando(null)}
        />
      )}
    </section>
  );
}
