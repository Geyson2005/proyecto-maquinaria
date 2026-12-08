import { useMemo, useState } from "react";
import { Alerta } from "../../components/Alerta";
import { DisponibilidadCalendario } from "../../components/DisponibilidadCalendario";
import { useConsultar } from "../../hooks/useConsultar";
import { obtenerEquipoCalendario } from "../../services/disponibilidadServicio";
import type { CalendarioParametros } from "../../types/equipo";
import { actualMesClave, desplazarMes } from "../../utils/fechas";

interface PropiedadesEquipoCalendarioPestana {
  equipoId: number;

  inicialMes?: string;
}

export function EquipoCalendarioPestana({
  equipoId,
  inicialMes,
}: PropiedadesEquipoCalendarioPestana) {
  const [mes, establecerMes] = useState(() => inicialMes ?? actualMesClave());
  const parametros = useMemo<CalendarioParametros>(
    () => ({ equipoId, mes }),
    [equipoId, mes],
  );
  const { datos, cargando, error } = useConsultar(obtenerEquipoCalendario, parametros);

  // Solo se dibujan los bloques del mes mostrado: al cambiar de mes se cargan únicamente esos datos.
  const bloqueos = datos !== null && datos.mes === mes ? datos.bloqueos : [];

  return (
    <div className="space-y-3">
      {error && <Alerta variante="error">{error}</Alerta>}
      <DisponibilidadCalendario
        mes={mes}
        bloqueos={bloqueos}
        cargando={cargando}
        alAnterior={() => establecerMes(desplazarMes(mes, -1))}
        alSiguiente={() => establecerMes(desplazarMes(mes, 1))}
      />
    </div>
  );
}
