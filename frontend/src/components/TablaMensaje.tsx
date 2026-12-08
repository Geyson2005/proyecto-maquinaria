import type { ReactNode } from "react";

interface PropiedadesTablaMensaje {
  colSpan: number;
  tono?: "neutral" | "error";
  children: ReactNode;
}

export function TablaMensaje({
  colSpan,
  tono = "neutral",
  children: hijos,
}: PropiedadesTablaMensaje) {
  return (
    <tr>
      <td
        colSpan={colSpan}
        className={`px-3 py-6 text-center text-sm ${tono === "error" ? "text-red-700" : "text-slate-500"}`}
      >
        {hijos}
      </td>
    </tr>
  );
}
