const fechaHora = new Intl.DateTimeFormat("es-PE", {
  dateStyle: "short",
  timeStyle: "short",
});

export function formatoFechaHora(valor: string | null | undefined): string {
  if (!valor) {
    return "—";
  }

  const fecha = new Date(valor);

  return Number.isNaN(fecha.getTime()) ? "—" : fechaHora.format(fecha);
}

export function camposAuditoriaEnEspanol(
  valores: Record<string, unknown> | null,
): Record<string, unknown> | null {
  if (valores === null) return null;

  const equivalencias: Record<string, string> = {
    rental_code: "codigo_alquiler",
    rental_status: "estado_alquiler",
    user_id: "usuario_id",
    user_agent: "agente_usuario",
    code: "codigo",
    name: "nombre",
    role: "rol",
    is_active: "esta_activo",
    document_type: "tipo_documento",
    document_number: "numero_documento",
    contact_name: "nombre_contacto",
    phone: "telefono",
    address: "direccion",
    description: "descripcion",
    notes: "notas",
    category_id: "categoria_id",
    brand: "marca",
    model: "modelo",
    serial_number: "numero_serie",
    location: "ubicacion",
    daily_rate: "tarifa_diaria",
    status: "estado",
    created_by: "creado_por",
    updated_by: "actualizado_por",
    equipment_id: "equipo_id",
    equipment_ids: "ids_equipos",
    rental_id: "alquiler_id",
    reservation_id: "reserva_id",
    rental_request_id: "solicitud_alquiler_id",
    request_code: "codigo_solicitud",
    start_date: "fecha_inicio",
    end_date: "fecha_fin",
    expected_return_date: "fecha_devolucion_prevista",
    reason: "motivo",
    source: "origen",
    amount_source: "origen_monto",
    total_amount: "monto_total",
    items: "detalles",
    quantity: "cantidad",
    "label": "etiqueta",
    from: "desde",
    to: "hasta",
  };

  const estados: Record<string, string> = {
    available: "disponible", rented: "alquilado", maintenance: "mantenimiento",
    damaged: "danado", inactive: "inactivo", pending: "pendiente", approved: "aprobada",
    rejected: "rechazada", cancelled: "cancelado", active: "activo", completed: "finalizado",
    pending_delivery: "pendiente_entrega", delivered: "entregado", returned: "devuelto",
    open: "abierta", in_review: "en_revision", resolved: "resuelta",
  };

  function traducir(valor: unknown, campo = ""): unknown {
    if (Array.isArray(valor)) return valor.map((elemento) => traducir(elemento));
    if (valor !== null && typeof valor === "object") {
      return Object.fromEntries(Object.entries(valor).map(([clave, contenido]) => {
        const destino = equivalencias[clave];
        const nombre = destino && !(destino in valor) ? destino : clave;
        return [nombre, traducir(contenido, destino ?? clave)];
      }));
    }
    if (typeof valor === "string") {
      if (campo === "origen_monto" && valor === "calculated") return "calculado";
      if (campo === "estado" || campo === "estado_alquiler") return estados[valor] ?? valor;
    }
    return valor;
  }

  return traducir(valores) as Record<string, unknown>;
}
