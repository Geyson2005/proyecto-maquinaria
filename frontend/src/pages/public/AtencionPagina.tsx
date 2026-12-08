import { Link } from "react-router";
import { AsistenteVirtual } from "../../components/AsistenteVirtual";
import { configuracionAsistente } from "../../config/asistente";
import { tarjetaClase } from "../../utils/estilos";

export function AtencionPagina() {
  const { telefonoContacto, correoContacto } = configuracionAsistente;

  return (
    <div className="min-h-screen bg-slate-100 px-4 py-8">
      <main className="mx-auto max-w-2xl space-y-4">
        <header>
          <h1 className="text-xl font-semibold text-slate-900">
            Atención al cliente
          </h1>
          <p className="mt-1 text-sm text-slate-600">
            Consulte la disponibilidad de nuestra maquinaria y deje su solicitud
            de alquiler.
          </p>
        </header>

        <section className={`${tarjetaClase} space-y-2 p-4`}>
          <h2 className="text-sm font-semibold text-slate-900">
            Nuestro asistente virtual puede ayudarle a
          </h2>
          <ul className="list-disc space-y-1 pl-5 text-sm text-slate-700">
            <li>
              Consultar si un equipo o una categoría está disponible en las
              fechas que necesita.
            </li>
            <li>Dejar una solicitud de alquiler con sus datos de contacto.</li>
          </ul>
          <p className="text-sm text-slate-600">
            El asistente no confirma alquileres ni precios: una persona de
            nuestro equipo revisará su solicitud y le contactará.
          </p>
        </section>

        <section
          className={`${tarjetaClase} space-y-2 p-4`}
          aria-label="Asistente virtual"
        >
          <h2 className="text-sm font-semibold text-slate-900">
            Asistente virtual
          </h2>
          <p className="text-sm text-slate-600">
            {configuracionAsistente.idBot
              ? "Use el botón de chat en la esquina inferior derecha para conversar."
              : "El chat está temporalmente fuera de servicio. Consulte la sección de contacto directo."}
          </p>
          <AsistenteVirtual />
        </section>

        <section className={`${tarjetaClase} space-y-1 p-4`} aria-label="Contacto">
          <h2 className="text-sm font-semibold text-slate-900">
            Contacto directo
          </h2>
          {telefonoContacto || correoContacto ? (
            <ul className="space-y-1 text-sm text-slate-700">
              {telefonoContacto && <li>{`Teléfono: ${telefonoContacto}`}</li>}
              {correoContacto && <li>{`Correo: ${correoContacto}`}</li>}
            </ul>
          ) : (
            <p className="text-sm text-slate-600">
              Consulte los datos de contacto con su asesor comercial.
            </p>
          )}
        </section>

        <p className="text-center text-xs text-slate-500">
          ¿Es parte del personal?{" "}
          <Link to="/iniciar-sesion" className="text-blue-700 hover:underline">
            Iniciar sesión
          </Link>
        </p>
      </main>
    </div>
  );
}

