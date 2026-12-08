function limpiar(valor: unknown): string {
  return typeof valor === "string" ? valor.trim() : "";
}

export const configuracionAsistente = {
  idBot: limpiar(import.meta.env.VITE_BOTPRESS_BOT_ID) || limpiar(import.meta.env.VITE_BOTPRESS_CLIENT_ID),
  tiempoCargaMs: 8000,
  telefonoContacto: limpiar(import.meta.env.VITE_CONTACT_PHONE),
  correoContacto: limpiar(import.meta.env.VITE_CONTACT_EMAIL),
};

