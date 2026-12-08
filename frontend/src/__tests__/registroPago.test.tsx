import { render, screen, waitFor } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { expect, it, vi } from "vitest";
import { PagoModal } from "../components/PagoModal";
import { api } from "../services/api";
import { hoyISO } from "../utils/fechas";

vi.mock("../services/api", () => ({ api: { post: vi.fn() } }));

it("envía el pago del formulario al alquiler y entrega el saldo que devuelve Laravel", async () => {
  const usuario = userEvent.setup();
  const alRegistrar = vi.fn();
  const resumen = {
    monto_total: "100.00", total_pagado: "35.50", saldo: "64.50",
    estado_cobranza: "parcial", etiqueta_cobranza: "Pago parcial",
  };
  vi.mocked(api.post).mockResolvedValue({ data: { data: { id: 1 }, resumen_alquiler: resumen } });
  render(<PagoModal alquilerId={8} saldo="100.00" alCerrar={vi.fn()} alRegistrar={alRegistrar} />);
  await usuario.type(screen.getByLabelText(/Importe/), "35.50");
  await usuario.selectOptions(screen.getByLabelText(/Medio de pago/), "transferencia");
  await usuario.type(screen.getByLabelText(/Referencia/), "OP-120");
  await usuario.click(screen.getByRole("button", { name: "Registrar pago" }));
  await waitFor(() => expect(alRegistrar).toHaveBeenCalledWith(resumen));
  expect(api.post).toHaveBeenCalledWith("/v1/alquileres/8/pagos", {
    monto: 35.5, metodo: "transferencia", fecha_pago: hoyISO(), referencia: "OP-120", notas: null,
  });
});
