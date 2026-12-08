import { configuracionAsistente } from "../config/asistente";
import { tarjetaClase } from "../utils/estilos";
import { Boton } from "./Boton";

interface PropiedadesAsistenteNoDisponible {
  alReintentar?: () => void;
}

export function AsistenteNoDisponible({ alReintentar }: PropiedadesAsistenteNoDisponible) {
  const { telefonoContacto, correoContacto } = configuracionAsistente;

  return (
    <div role="status" className={`${tarjetaClase} space-y-2 p-4`}>
      <h2 className="text-sm font-semibold text-slate-900">
        El asistente no está disponible por ahora
      </h2>
      <p className="text-sm text-slate-600">
        Puede comunicarse directamente con nuestro equipo.
      </p>

      {telefonoContacto || correoContacto ? (
        <ul className="space-y-1 text-sm text-slate-700">
          {telefonoContacto && <li>{`Teléfono: ${telefonoContacto}`}</li>}
          {correoContacto && <li>{`Correo: ${correoContacto}`}</li>}
        </ul>
      ) : (
        <p className="text-sm text-slate-600">Intente nuevamente más tarde.</p>
      )}

      {alReintentar && (
        <Boton variante="secundario" onClick={alReintentar}>
          Reintentar
        </Boton>
      )}
    </div>
  );
}
