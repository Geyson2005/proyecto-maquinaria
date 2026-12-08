import { useState, type FormEvent } from "react";
import { Alerta } from "../../components/Alerta";
import { DisponibilidadMotivos } from "../../components/DisponibilidadMotivos";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { EstadoInsignia } from "../../components/EstadoInsignia";
import { useConsultar } from "../../hooks/useConsultar";
import { obtenerEquipoDisponibilidad } from "../../services/disponibilidadServicio";
import type { EquipoDisponibilidadParametros } from "../../types/equipo";
import { agregarDias, hoyISO } from "../../utils/fechas";
import { validarFechaRango } from "../../utils/equipoValidadores";
import { campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";

function DisponibilidadResultado({ query: parametrosConsulta }: { query: EquipoDisponibilidadParametros }) {
  const { datos, cargando, error } = useConsultar(obtenerEquipoDisponibilidad, parametrosConsulta);

  if (error) {
    return <Alerta variante="error">{error}</Alerta>;
  }

  if (cargando || datos === null) {
    return (
      <p className="text-sm text-slate-500">Consultando disponibilidad...</p>
    );
  }

  return (
    <div className="space-y-2">
      <EstadoInsignia variante={datos.disponible ? "exito" : "error"}>
        {datos.disponible ? "Disponible" : "No disponible"}
      </EstadoInsignia>
      <DisponibilidadMotivos motivos={datos.motivos} />
    </div>
  );
}

export function EquipoDisponibilidadPestana({
  equipoId,
}: {
  equipoId: number;
}) {
  const [inicio, establecerInicio] = useState(() => hoyISO());
  const [fin, establecerFin] = useState(() => agregarDias(hoyISO(), 6));
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [parametrosConsulta, establecerQuery] = useState<EquipoDisponibilidadParametros | null>(null);

  function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();

    const validacion = validarFechaRango(inicio, fin);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerQuery({ equipoId, inicio, fin });
  }

  return (
    <div className="space-y-4">
      <form
        onSubmit={manejarEnviar}
        noValidate
        className="grid items-start gap-3 sm:grid-cols-3"
      >
        <FormularioCampo
          etiqueta="Fecha inicial"
          htmlFor="availability-start"
          error={errores.inicio}
          required
        >
          <input
            id="availability-start"
            type="date"
            value={inicio}
            onChange={(evento) => establecerInicio(evento.target.value)}
            className={campoClase(Boolean(errores.inicio))}
            aria-invalid={Boolean(errores.inicio)}
          />
        </FormularioCampo>
        <FormularioCampo
          etiqueta="Fecha final"
          htmlFor="availability-end"
          error={errores.fin}
          required
        >
          <input
            id="availability-end"
            type="date"
            value={fin}
            onChange={(evento) => establecerFin(evento.target.value)}
            className={campoClase(Boolean(errores.fin))}
            aria-invalid={Boolean(errores.fin)}
          />
        </FormularioCampo>
        <div className="sm:pt-6">
          <Boton type="submit">Consultar</Boton>
        </div>
      </form>

      {parametrosConsulta && <DisponibilidadResultado query={parametrosConsulta} />}
    </div>
  );
}
