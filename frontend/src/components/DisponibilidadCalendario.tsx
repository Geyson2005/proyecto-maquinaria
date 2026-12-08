import type { BloqueCalendario, TipoBloqueCalendario } from "../types/equipo";
import { construirCalendario } from "../utils/calendario";
import { largaFecha, mesEtiqueta } from "../utils/fechas";
import { Boton } from "./Boton";

interface PropiedadesDisponibilidadCalendario {
  mes: string;
  bloqueos: BloqueCalendario[];
  cargando: boolean;
  alAnterior: () => void;
  alSiguiente: () => void;
}

const DIAS_SEMANA = ["Lu", "Ma", "Mi", "Ju", "Vi", "Sá", "Do"];

const ESTILOS_BLOQUEO: Record<TipoBloqueCalendario, string> = {
  reserva: "bg-blue-100 text-blue-900",
  alquiler: "bg-amber-100 text-amber-900",
  mantenimiento: "bg-slate-300 text-slate-800",
};

const LEYENDA: { tipo: TipoBloqueCalendario; etiqueta: string }[] = [
  { tipo: "reserva", etiqueta: "Reservado" },
  { tipo: "alquiler", etiqueta: "Alquilado" },
  { tipo: "mantenimiento", etiqueta: "Mantenimiento" },
];

function capitalizar(texto: string): string {
  return texto.charAt(0).toUpperCase() + texto.slice(1);
}

export function DisponibilidadCalendario({
  mes,
  bloqueos,
  cargando,
  alAnterior,
  alSiguiente,
}: PropiedadesDisponibilidadCalendario) {
  const semanas = construirCalendario(mes, bloqueos);

  return (
    <div>
      <div className="mb-3 flex items-center justify-between gap-2">
        <Boton
          variante="secundario"
          tamano="sm"
          onClick={alAnterior}
          aria-label="Mes anterior"
        >
          ←
        </Boton>
        <h3 className="text-sm font-semibold text-slate-900">
          {capitalizar(mesEtiqueta(mes))}
        </h3>
        <Boton
          variante="secundario"
          tamano="sm"
          onClick={alSiguiente}
          aria-label="Mes siguiente"
        >
          →
        </Boton>
      </div>

      <p className="mb-2 h-4 text-xs text-slate-500" role="status">
        {cargando ? "Cargando calendario..." : ""}
      </p>

      <table className="w-full table-fixed border-collapse text-center text-sm">
        <thead>
          <tr>
            {DIAS_SEMANA.map((diaSemana) => (
              <th
                key={diaSemana}
                className="pb-1 text-xs font-semibold text-slate-500"
              >
                {diaSemana}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {semanas.map((semana, semanaIndice) => (
            <tr key={semanaIndice}>
              {semana.map((celda, celdaIndice) =>
                celda === null ? (
                  <td key={celdaIndice} className="border border-slate-100 p-2" />
                ) : (
                  <td
                    key={celda.fecha}
                    aria-label={`${largaFecha(celda.fecha)}: ${celda.etiqueta ?? "Libre"}`}
                    className={`border border-slate-200 p-2 ${celda.tipo ? ESTILOS_BLOQUEO[celda.tipo] : "bg-white text-slate-700"}`}
                  >
                    {celda.dia}
                  </td>
                ),
              )}
            </tr>
          ))}
        </tbody>
      </table>

      <ul className="mt-3 flex flex-wrap gap-3 text-xs text-slate-600">
        {LEYENDA.map((detalle) => (
          <li key={detalle.tipo} className="flex items-center gap-1">
            <span
              className={`inline-block h-3 w-3 rounded ${ESTILOS_BLOQUEO[detalle.tipo]}`}
              aria-hidden="true"
            />
            {detalle.etiqueta}
          </li>
        ))}
      </ul>
    </div>
  );
}
