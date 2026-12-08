import type {
  ValoresCierreMantenimiento,
  DatosCierreMantenimiento,
  ValoresFormularioMantenimiento,
  DatosMantenimiento,
  TipoMantenimiento,
} from "../types/mantenimiento";

function vacioANulo(valor: string): string | null {
  const texto = valor.trim();

  return texto === "" ? null : texto;
}

export function aDatosMantenimiento(
  valores: ValoresFormularioMantenimiento,
): DatosMantenimiento {
  return {
    equipo_id: Number(valores.equipo_id),
    tipo: valores.tipo as TipoMantenimiento,
    fecha_inicio: valores.fecha_inicio,
    fecha_fin: vacioANulo(valores.fecha_fin),
    descripcion: valores.descripcion.trim(),
    notas: vacioANulo(valores.notas),
    tecnico_id: Number(valores.tecnico_id),
    incidencia_id: valores.incidencia_id === "" ? null : Number(valores.incidencia_id),
  };
}

export function aDatosCierre(
  valores: ValoresCierreMantenimiento,
  tipo: TipoMantenimiento,
): DatosCierreMantenimiento {
  return {
    notas_cierre: vacioANulo(valores.notas_cierre),
    fecha_proximo_mantenimiento:
      tipo === "preventivo" ? vacioANulo(valores.fecha_proximo_mantenimiento) : null,
    resolver_incidencia: valores.resolver_incidencia,
  };
}
