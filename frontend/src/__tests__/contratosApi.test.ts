import { describe, expect, it } from "vitest";
import { mapearServidorErrores } from "../utils/alquilerDatos";
import { obtenerCompromisos } from "../utils/apiErrores";
import { obtenerCampoErrores } from "../utils/errores";
import { aEntregaDatos, mapearDetalleErrores } from "../utils/operacionDatos";
import { camposAuditoriaEnEspanol } from "../utils/formato";

describe("contratos de la API en español", () => {
  it("traduce el detalle de auditoria historico sin alterar el registro original", () => {
    const original = Object.freeze({ alquiler_id: 6, ids_equipos: [6], rental_code: "ALQ-000002", rental_status: "finalizado" });
    expect(camposAuditoriaEnEspanol(original)).toEqual({
      alquiler_id: 6, ids_equipos: [6], codigo_alquiler: "ALQ-000002", estado_alquiler: "finalizado",
    });
    expect(original.rental_code).toBe("ALQ-000002");
    expect(camposAuditoriaEnEspanol(null)).toBeNull();
  });

  it("conserva todos los valores si un registro tiene claves antiguas y nuevas", () => {
    const valores = { rental_code: "ALQ-000001", codigo_alquiler: "ALQ-000002" };
    expect(camposAuditoriaEnEspanol(valores)).toEqual(valores);
  });

  it("conserva el sobre errors de Laravel y ubica el error en la fila enviada", () => {
    const error = {
      isAxiosError: true,
      response: {
        status: 422,
        data: {
          errors: {
            "detalles.1.equipo_id": ["El equipo no está disponible."],
            fecha_entrega: ["La fecha no es válida."],
          },
        },
      },
    };

    expect(mapearDetalleErrores(obtenerCampoErrores(error), [0, 3])).toEqual({
      linea_3: "El equipo no está disponible.",
      fecha_entrega: "La fecha no es válida.",
    });
  });

  it("asocia la validación de una solicitud con su detalle del formulario", () => {
    expect(mapearServidorErrores({ "detalles.2.cantidad": "Cantidad inválida." })).toEqual({
      detalle_2: "Cantidad inválida.",
    });
  });

  it("recupera los compromisos que impiden desactivar un equipo", () => {
    const compromiso = {
      bloqueo_id: 7,
      tipo: "reserva",
      etiqueta: "Reservado",
      desde: "2026-12-10",
      hasta: "2026-12-15",
    };

    expect(obtenerCompromisos({
      isAxiosError: true,
      response: { data: { compromisos: [compromiso] } },
    })).toEqual([compromiso]);
  });

  it("envía únicamente los equipos seleccionados con las claves del backend", () => {
    const linea = {
      equipo_id: 11,
      codigo: "EXC-011",
      nombre: "Excavadora",
      seleccionado: true,
      condicion: "bueno" as const,
      accesorios: "  Cuchara  ",
      observaciones: "",
    };

    expect(aEntregaDatos({
      fecha_entrega: "2026-12-10",
      nombre_receptor: "  Juan  ",
      notas: "",
      lineas: [linea, { ...linea, equipo_id: 12, seleccionado: false }],
    })).toEqual({
      fecha_entrega: "2026-12-10",
      nombre_receptor: "Juan",
      notas: null,
      detalles: [{
        equipo_id: 11,
        condicion: "bueno",
        accesorios: "Cuchara",
        observaciones: null,
      }],
    });
  });
});


it("traduce auditoria historica anidada sin modificar textos libres", () => {
  const original = Object.freeze({
    items: [{ equipment_id: 4, status: "available", name: "active", label: "Equipo" }],
    amount_source: "calculated",
  });
  expect(camposAuditoriaEnEspanol(original)).toEqual({
    detalles: [{ equipo_id: 4, estado: "disponible", nombre: "active", etiqueta: "Equipo" }],
    origen_monto: "calculado",
  });
  expect(original.items[0].status).toBe("available");
});
