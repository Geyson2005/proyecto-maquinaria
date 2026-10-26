/**
 * Quita los parámetros vacíos para no enviarlos en la URL.
 */
export function cleanParams<T extends object>(
  params: T,
): Record<string, string | number> {
  const result: Record<string, string | number> = {};

  for (const [key, value] of Object.entries(params)) {
    if (value === undefined || value === null || value === "") {
      continue;
    }
    result[key] = value as string | number;
  }

  return result;
}
