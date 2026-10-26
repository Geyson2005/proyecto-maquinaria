type EnvName = "VITE_API_URL" | "VITE_BACKEND_URL";

function requireEnv(name: EnvName): string {
  const value = import.meta.env[name];

  if (!value) {
    throw new Error(
      `Falta la variable de entorno ${name}. Revisa frontend/.env`,
    );
  }

  return value.replace(/\/+$/, "");
}

export const env = {
  apiUrl: requireEnv("VITE_API_URL"),
  backendUrl: requireEnv("VITE_BACKEND_URL"),
} as const;
