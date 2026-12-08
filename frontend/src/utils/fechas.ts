const NOMBRES_MESES = [
  "enero",
  "febrero",
  "marzo",
  "abril",
  "mayo",
  "junio",
  "julio",
  "agosto",
  "septiembre",
  "octubre",
  "noviembre",
  "diciembre",
];

function completarDigitos(valor: number): string {
  return String(valor).padStart(2, "0");
}

function interpretarFecha(
  valor: string,
): { year: number; mes: number; dia: number } | null {
  const coincidencia = /^(\d{4})-(\d{2})-(\d{2})$/.exec(valor);

  if (!coincidencia) {
    return null;
  }

  return {
    year: Number(coincidencia[1]),
    mes: Number(coincidencia[2]),
    dia: Number(coincidencia[3]),
  };
}


export function formatoFecha(valor: string | null | undefined): string {
  if (!valor) {
    return "—";
  }

  const partes = interpretarFecha(valor);

  return partes ? `${completarDigitos(partes.dia)}/${completarDigitos(partes.mes)}/${partes.year}` : "—";
}

export function formatoPeriodo(desde: string | null, hasta: string | null): string {
  if (!desde) {
    return "";
  }

  return `${formatoFecha(desde)} – ${hasta ? formatoFecha(hasta) : "sin fecha de fin"}`;
}

export function hoyISO(ahora: Date = new Date()): string {
  return `${ahora.getFullYear()}-${completarDigitos(ahora.getMonth() + 1)}-${completarDigitos(ahora.getDate())}`;
}

export function actualMesClave(ahora: Date = new Date()): string {
  return hoyISO(ahora).slice(0, 7);
}

export function agregarDias(fecha: string, dias: number): string {
  const partes = interpretarFecha(fecha);

  if (!partes) {
    return fecha;
  }

  const movido = new Date(
    Date.UTC(partes.year, partes.mes - 1, partes.dia + dias),
  );

  return `${movido.getUTCFullYear()}-${completarDigitos(movido.getUTCMonth() + 1)}-${completarDigitos(movido.getUTCDate())}`;
}


export function diasEntre(inicio: string, fin: string): number {
  const a = interpretarFecha(inicio);
  const b = interpretarFecha(fin);

  if (!a || !b) {
    return 0;
  }

  const diferencia =
    Date.UTC(b.year, b.mes - 1, b.dia) - Date.UTC(a.year, a.mes - 1, a.dia);

  return Math.round(diferencia / 86_400_000) + 1;
}

export function desplazarMes(mes: string, diferencia: number): string {
  const [anioTexto, mesTexto] = mes.split("-");
  const total = Number(anioTexto) * 12 + (Number(mesTexto) - 1) + diferencia;

  return `${Math.floor(total / 12)}-${completarDigitos((total % 12) + 1)}`;
}

export function mesEtiqueta(mes: string): string {
  const [anioTexto, mesTexto] = mes.split("-");

  return `${NOMBRES_MESES[Number(mesTexto) - 1]} de ${anioTexto}`;
}

export function diasEnMes(mes: string): number {
  const [anioTexto, mesTexto] = mes.split("-");

  return new Date(
    Date.UTC(Number(anioTexto), Number(mesTexto), 0),
  ).getUTCDate();
}


export function diaSemanaDePrimeroDia(mes: string): number {
  const [anioTexto, mesTexto] = mes.split("-");
  const diaSemana = new Date(
    Date.UTC(Number(anioTexto), Number(mesTexto) - 1, 1),
  ).getUTCDay();

  return (diaSemana + 6) % 7;
}


export function largaFecha(valor: string): string {
  const partes = interpretarFecha(valor);

  return partes ? `${partes.dia} de ${NOMBRES_MESES[partes.mes - 1]}` : valor;
}
