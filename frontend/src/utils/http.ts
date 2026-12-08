
export function limpiarParametros<T extends object>(
  parametros: T,
): Record<string, string | number> {
  const resultado: Record<string, string | number> = {};

  for (const [clave, valor] of Object.entries(parametros)) {
    if (valor === undefined || valor === null || valor === "") {
      continue;
    }
    resultado[clave] = valor as string | number;
  }

  return resultado;
}
