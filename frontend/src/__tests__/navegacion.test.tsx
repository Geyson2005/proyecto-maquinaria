import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { createMemoryRouter, matchRoutes, RouterProvider } from "react-router";
import ts from "typescript";
import { afterAll, beforeEach, describe, expect, it, vi } from "vitest";
import { AutenticacionContexto } from "../context/autenticacionContexto";
import { router, rutas } from "../router";
import { obtenerAlquilerSolicitud } from "../services/alquilerSolicitudServicio";
import { crearReserva, obtenerReserva } from "../services/reservaServicio";
import { crearAlquiler, obtenerAlquiler } from "../services/alquilerServicio";
import type { AlquilerSolicitud, Reserva } from "../types/alquileres";
import type { Alquiler } from "../types/alquilerOperaciones";
import type { Rol } from "../types/autenticacion";
import { SECCIONES_ANTERIORES } from "../utils/navegacion";

vi.mock("../services/alquilerSolicitudServicio", async (importar) => ({
  ...await importar<typeof import("../services/alquilerSolicitudServicio")>(),
  obtenerAlquilerSolicitud: vi.fn(),
}));
vi.mock("../services/reservaServicio", async (importar) => ({
  ...await importar<typeof import("../services/reservaServicio")>(),
  obtenerReserva: vi.fn(),
  crearReserva: vi.fn(),
}));
vi.mock("../services/alquilerServicio", async (importar) => ({
  ...await importar<typeof import("../services/alquilerServicio")>(),
  obtenerAlquiler: vi.fn(),
  crearAlquiler: vi.fn(),
}));

const cliente = { id: 2, nombre: "Constructora de prueba", tipo_documento: "ruc", numero_documento: "20000000001" };
const fechas = { created_at: "2026-12-01T12:00:00Z", updated_at: "2026-12-01T12:00:00Z" };
const solicitud: AlquilerSolicitud = {
  id: 3, codigo: "REQ-000003", cliente_id: 2, cliente, prospecto: null,
  inicio_solicitado: "2026-12-10", fin_solicitado: "2026-12-15",
  estado: "aprobada", etiqueta_estado: "Aprobada", origen: "interno", etiqueta_origen: "Interno",
  notas: null, motivo_decision: null, decidido_en: null, creado_por: 1, actualizado_por: null,
  reservas: [], detalles: [{
    id: 4, equipo_id: 5, equipos: { id: 5, codigo: "MEZ-005", nombre: "Mezcladora" },
    categoria_id: null, categoria: null, cantidad: 1,
  }], ...fechas,
};
const reserva: Reserva = {
  id: 8, codigo: "RES-000008", solicitud_alquiler_id: 3, cliente_id: 2, cliente,
  fecha_inicio: "2026-12-10", fecha_fin: "2026-12-15", estado: "activo", etiqueta_estado: "Activa",
  vence_en: null, cancelado_en: null, cancelado_por: null, motivo_cancelacion: null,
  detalles: solicitud.detalles?.map((detalle) => ({ id: detalle.id, equipo_id: 5, equipos: detalle.equipos })),
  creado_por: 1, ...fechas,
};
const alquiler: Alquiler = {
  id: 9, codigo: "ALQ-000009", reserva_id: 8, reserva: { id: 8, codigo: reserva.codigo },
  solicitud_alquiler_id: 3, cliente_id: 2, cliente, fecha_inicio: reserva.fecha_inicio,
  fecha_devolucion_prevista: reserva.fecha_fin, estado: "pendiente_entrega", etiqueta_estado: "Pendiente de entrega",
  estado_seguimiento: "pendiente", etiqueta_seguimiento: "Pendiente", dias_atraso: 0,
  monto_total: "500.00", origen_monto: "manual", completado_en: null, cancelado_en: null,
  cancelado_por: null, motivo_cancelacion: null, creado_por: 1, detalles: [], ...fechas,
};

function mostrar(ruta: string, rol: Rol = "administrador") {
  const navegador = createMemoryRouter(rutas, { initialEntries: [ruta] });
  render(<AutenticacionContexto.Provider value={{
    usuario: {
      id: 1, nombre: "Usuario de prueba", email: "admin@example.test", rol,
      etiqueta_rol: rol, esta_activo: true, ultimo_acceso_en: null, ...fechas,
    },
    estado: "autenticado", inicioSesion: vi.fn(), cerrarSesion: vi.fn(),
  }}><RouterProvider router={navegador} /></AutenticacionContexto.Provider>);
  return navegador;
}

beforeEach(() => {
  vi.clearAllMocks();
  vi.mocked(obtenerAlquilerSolicitud).mockResolvedValue(solicitud);
  vi.mocked(obtenerReserva).mockResolvedValue(reserva);
  vi.mocked(crearReserva).mockResolvedValue(reserva);
  vi.mocked(obtenerAlquiler).mockResolvedValue(alquiler);
  vi.mocked(crearAlquiler).mockResolvedValue(alquiler);
});
afterAll(() => router.dispose());

describe("navegacion entre solicitudes, reservas y alquileres", () => {
  it.each([
    ["/reservas/new?request=3", "/reservas/nuevo", "?solicitud=3"],
    ["/reservations/new?request=3", "/reservas/nuevo", "?solicitud=3"],
    ["/alquileres/new?reservation=8", "/alquileres/nuevo", "?reserva=8"],
  ])("recupera la URL anterior %s con sus datos de origen", async (anterior, destino, parametros) => {
    const navegador = mostrar(anterior);
    await waitFor(() => expect(navegador.state.location.pathname).toBe(destino));
    expect(navegador.state.location.search).toBe(parametros);
    expect(await screen.findByText(cliente.nombre)).toBeInTheDocument();
    expect(screen.queryByText("Página no encontrada")).not.toBeInTheDocument();
    navegador.dispose();
  });

  it("permite crear una reserva desde una solicitud y convertirla en alquiler", async () => {
    const usuario = userEvent.setup();
    const navegador = mostrar("/solicitudes-alquiler/3");
    await usuario.click(await screen.findByRole("link", { name: "Crear reserva" }));
    expect(navegador.state.location.pathname).toBe("/reservas/nuevo");
    expect(navegador.state.location.search).toBe("?solicitud=3");
    await usuario.click(await screen.findByRole("button", { name: "Crear reserva" }));
    await screen.findByRole("heading", { name: `Reserva ${reserva.codigo}` });
    expect(crearReserva).toHaveBeenCalledWith({ solicitud_alquiler_id: 3, ids_equipos: [], vence_en: null });

    await usuario.click(screen.getByRole("link", { name: "Convertir en alquiler" }));
    expect(navegador.state.location.pathname).toBe("/alquileres/nuevo");
    expect(navegador.state.location.search).toBe("?reserva=8");
    await usuario.click(await screen.findByRole("button", { name: "Crear alquiler" }));
    await screen.findByRole("heading", { name: `Alquiler ${alquiler.codigo}` });
    expect(crearAlquiler).toHaveBeenCalledWith({ reserva_id: 8, monto_total: null });
    navegador.dispose();
  });

  it.each([
    ["/reservas/nuevo?request=3", /Reserva a partir de una solicitud aprobada/],
    ["/alquileres/nuevo?reservation=8", /Alquiler a partir de una reserva activa/],
  ])("acepta parametros anteriores tambien en %s", async (ruta, descripcion) => {
    const navegador = mostrar(ruta);
    expect(await screen.findByText(descripcion)).toBeInTheDocument();
    expect(await screen.findByText(cliente.nombre)).toBeInTheDocument();
    navegador.dispose();
  });

  it("conserva otros parametros y el fragmento al recuperar una URL anterior", async () => {
    const navegador = mostrar("/reservas/new?request=3&origen=detalle#equipos");
    await waitFor(() => expect(navegador.state.location.pathname).toBe("/reservas/nuevo"));
    const parametros = new URLSearchParams(navegador.state.location.search);
    expect(parametros.get("solicitud")).toBe("3");
    expect(parametros.get("origen")).toBe("detalle");
    expect(navegador.state.location.hash).toBe("#equipos");
    navegador.dispose();
  });

  it("las URLs anteriores siguen respetando los permisos del usuario", async () => {
    const navegador = mostrar("/reservas/new?request=3", "tecnico_mantenimiento");
    expect(await screen.findByRole("heading", { name: "Acceso denegado" })).toBeInTheDocument();
    expect(obtenerAlquilerSolicitud).not.toHaveBeenCalled();
    navegador.dispose();
  });

  it("mantiene el 404 para una ruta que realmente no existe", async () => {
    const navegador = mostrar("/pagina-inexistente");
    expect(await screen.findByRole("heading", { name: "Página no encontrada" })).toBeInTheDocument();
    navegador.dispose();
  });
});

describe("enlaces internos de todos los modulos", () => {
  it("todos los destinos escritos en el codigo llegan a una ruta vigente", () => {
    const fuentes = import.meta.glob<string>([
      "../pages/**/*.tsx", "../components/**/*.tsx", "../layouts/**/*.tsx", "../utils/navegacion.ts",
    ], { query: "?raw", import: "default", eager: true });
    const rotos: string[] = [];
    let comprobados = 0;
    for (const [archivo, contenido] of Object.entries(fuentes)) {
      const arbol = ts.createSourceFile(archivo, contenido, ts.ScriptTarget.Latest, true, ts.ScriptKind.TSX);
      function comprobar(nodo: ts.Node) {
        let destino: string | undefined;
        if (ts.isStringLiteral(nodo) || ts.isNoSubstitutionTemplateLiteral(nodo)) destino = nodo.text;
        if (ts.isTemplateExpression(nodo)) destino = nodo.getText(arbol).slice(1, -1).replace(/\$\{[^}]+\}/g, "1");
        if (destino?.startsWith("/") && !destino.startsWith("//")) {
          comprobados++;
          const coincidencias = matchRoutes(rutas, destino);
          const ultima = coincidencias?.at(-1)?.route;
          const seccion = new URL(destino, "http://localhost").pathname.split("/")[1];
          if (!ultima || ultima.path === "*" || SECCIONES_ANTERIORES[seccion]
            || /\/(new|edit)(\/|\?|$)/.test(destino)
            || /[?&](request|reservation|equipment)=/.test(destino)) {
            rotos.push(`${archivo}: ${destino}`);
          }
        }
        ts.forEachChild(nodo, comprobar);
      }
      comprobar(arbol);
    }
    expect(comprobados).toBeGreaterThan(50);
    expect(rotos).toEqual([]);
  });
});
