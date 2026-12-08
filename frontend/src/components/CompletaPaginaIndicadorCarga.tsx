export function CompletaPaginaIndicadorCarga() {
  return (
    <div
      className="flex min-h-screen items-center justify-center"
      role="status"
      aria-label="Cargando"
    >
      <span className="h-8 w-8 animate-spin rounded-full border-4 border-slate-300 border-t-blue-600" />
    </div>
  );
}
