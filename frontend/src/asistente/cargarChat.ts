type InstanciaChat = { destroy(): void };
type CanalChat = {
  mount(opciones: Record<string, unknown>): Promise<InstanciaChat>;
};

declare global {
  interface Window {
    VdkEdgeWebchat?: CanalChat;
  }
}

export const origenChat = "https://vdk-viber-runtime-prod.bot.botpress.host";
let carga: Promise<CanalChat> | undefined;

export function cargarChat(): Promise<CanalChat> {
  if (carga) return carga;
  const estilos = document.createElement("link");
  estilos.rel = "stylesheet";
  estilos.href = origenChat + "/edge/webchat.css";
  const script = document.createElement("script");
  script.src = origenChat + "/edge/webchat.js";

  carga = Promise.all([estilos, script].map(elemento => new Promise<void>((resolver, rechazar) => {
    elemento.onload = () => resolver();
    elemento.onerror = () => rechazar(new Error("No se pudo cargar el chat"));
    document.head.append(elemento);
  }))).then(() => {
    if (!window.VdkEdgeWebchat) throw new Error("Canal no disponible");
    return window.VdkEdgeWebchat;
  }).catch(error => {
    estilos.remove();
    script.remove();
    carga = undefined;
    throw error;
  });
  return carga;
}
