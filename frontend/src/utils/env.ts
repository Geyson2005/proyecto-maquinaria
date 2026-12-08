type NombreVariableEntorno = "VITE_API_URL" | "VITE_BACKEND_URL";

function requerirVariableEntorno(nombre: NombreVariableEntorno): string {
  const valor = import.meta.env[nombre];

  if (!valor) {
    throw new Error(
      `Falta la variable de entorno ${nombre}. Revisa frontend/.env`,
    );
  }

  return valor.replace(/\/+$/, "");
}

export const env = {
  apiUrl: requerirVariableEntorno("VITE_API_URL"),
  backendUrl: requerirVariableEntorno("VITE_BACKEND_URL"),
} as const;
