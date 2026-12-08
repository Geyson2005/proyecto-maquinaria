import { useEffect, useState } from "react";
import { cargarChat, origenChat } from "../asistente/cargarChat";
import { configuracionAsistente } from "../config/asistente";
import { AsistenteNoDisponible } from "./AsistenteNoDisponible";

export function AsistenteVirtual() {
  const [fase, establecerFase] = useState<"cargando" | "listo" | "fallo">("cargando");
  const [intento, establecerIntento] = useState(0);
  const { idBot, tiempoCargaMs } = configuracionAsistente;

  useEffect(() => {
    if (!idBot) return;
    const controlador = new AbortController();
    let destruir: (() => void) | undefined;
    const temporizador = setTimeout(() => {
      controlador.abort();
      establecerFase("fallo");
    }, tiempoCargaMs);

    async function iniciar() {
      const [canal, respuesta] = await Promise.all([
        cargarChat(),
        fetch(origenChat + "/edge/bots/" + encodeURIComponent(idBot) + "/config", {
          signal: controlador.signal,
        }),
      ]);
      if (!respuesta.ok) throw new Error("Configuración no disponible");
      const { webchat } = await respuesta.json();
      if (controlador.signal.aborted) return;
      const chat = await canal.mount({ ...webchat, mode: "bubble", baseUrl: origenChat, botId: idBot });
      if (controlador.signal.aborted) chat.destroy();
      else {
        destruir = () => chat.destroy();
        establecerFase("listo");
      }
    }

    iniciar().catch(() => {
      if (!controlador.signal.aborted) establecerFase("fallo");
    }).finally(() => clearTimeout(temporizador));

    return () => {
      clearTimeout(temporizador);
      controlador.abort();
      destruir?.();
    };
  }, [idBot, intento, tiempoCargaMs]);

  if (!idBot || fase === "listo") return null;
  if (fase === "cargando") return <p role="status">Cargando el asistente...</p>;
  return <AsistenteNoDisponible alReintentar={() => {
    establecerFase("cargando");
    establecerIntento(actual => actual + 1);
  }} />;
}
