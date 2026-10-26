import type { ReactNode } from "react";

type Variant = "success" | "error" | "neutral";

interface StatusBadgeProps {
  variant: Variant;
  children: ReactNode;
}

const styles: Record<Variant, string> = {
  success: "bg-emerald-100 text-emerald-800",
  error: "bg-red-100 text-red-800",
  neutral: "bg-slate-100 text-slate-700",
};

export function StatusBadge({ variant, children }: StatusBadgeProps) {
  return (
    <span
      className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${styles[variant]}`}
    >
      {children}
    </span>
  );
}
