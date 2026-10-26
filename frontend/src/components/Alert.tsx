import type { ReactNode } from "react";

type Variant = "success" | "error" | "info";

interface AlertProps {
  variant?: Variant;
  children: ReactNode;
  onClose?: () => void;
}

const styles: Record<Variant, string> = {
  success: "border-emerald-200 bg-emerald-50 text-emerald-800",
  error: "border-red-200 bg-red-50 text-red-800",
  info: "border-blue-200 bg-blue-50 text-blue-800",
};

export function Alert({ variant = "info", children, onClose }: AlertProps) {
  return (
    <div
      role={variant === "error" ? "alert" : "status"}
      className={`flex items-start justify-between gap-3 rounded border px-3 py-2 text-sm ${styles[variant]}`}
    >
      <div>{children}</div>
      {onClose && (
        <button
          type="button"
          onClick={onClose}
          className="text-xs font-medium underline"
          aria-label="Cerrar mensaje"
        >
          Cerrar
        </button>
      )}
    </div>
  );
}
