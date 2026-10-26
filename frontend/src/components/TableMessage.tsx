import type { ReactNode } from "react";

interface TableMessageProps {
  colSpan: number;
  tone?: "neutral" | "error";
  children: ReactNode;
}

export function TableMessage({
  colSpan,
  tone = "neutral",
  children,
}: TableMessageProps) {
  return (
    <tr>
      <td
        colSpan={colSpan}
        className={`px-3 py-6 text-center text-sm ${tone === "error" ? "text-red-700" : "text-slate-500"}`}
      >
        {children}
      </td>
    </tr>
  );
}
