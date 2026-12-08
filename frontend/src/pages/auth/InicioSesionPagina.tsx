import { useState, type FormEvent } from "react";
import { Link, Navigate, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { CompletaPaginaIndicadorCarga } from "../../components/CompletaPaginaIndicadorCarga";
import { useAutenticacion } from "../../hooks/useAutenticacion";
import { obtenerErrorMensaje } from "../../utils/errores";
import { campoClase } from "../../utils/estilos";
import { validarInicioSesion, type CampoErrores } from "../../utils/validadores";

export function InicioSesionPagina() {
  const { usuario, estado, inicioSesion } = useAutenticacion();
  const ubicacion = useLocation();
  const [correo, establecerCorreo] = useState("");
  const [contrasena, establecerContrasena] = useState("");
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [errorFormulario, establecerErrorFormulario] = useState<string | null>(null);
  const [enviando, establecerEnviando] = useState(false);

  const destino = (ubicacion.state as { from?: string } | null)?.from ?? "/";

  if (estado === "cargando") {
    return <CompletaPaginaIndicadorCarga />;
  }

  if (usuario !== null) {
    return <Navigate to={destino} replace />;
  }

  async function manejarEnvio(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerErrorFormulario(null);

    const validacion = validarInicioSesion(correo, contrasena);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerEnviando(true);
    try {
      await inicioSesion({ email: correo.trim(), password: contrasena });
    } catch (error) {
      establecerErrorFormulario(obtenerErrorMensaje(error));
      establecerEnviando(false);
    }
  }

  return (
    <div className="grid min-h-screen bg-slate-100 md:grid-cols-2">
      <div aria-hidden="true" className="hidden bg-cover bg-center md:block" style={{ backgroundImage: "url('/imagenes/inicio-sesion.jpg')" }} />
      <main className="flex items-center justify-center px-4 py-8">
        <div className="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
          <h1 className="text-lg font-semibold text-slate-900">
            Sistema de Maquinaria
          </h1>
          <p className="mb-4 text-sm text-slate-500">
            Inicie sesión para continuar
          </p>

          {errorFormulario && (
            <div className="mb-3">
              <Alerta variante="error">{errorFormulario}</Alerta>
            </div>
          )}

          <form onSubmit={manejarEnvio} noValidate className="space-y-3">
            <FormularioCampo
              etiqueta="Correo electrónico"
              htmlFor="email"
              error={errores.email}
              required
            >
              <input
                id="email"
                type="email"
                autoComplete="username"
                value={correo}
                onChange={(evento) => establecerCorreo(evento.target.value)}
                className={campoClase(Boolean(errores.email))}
                aria-invalid={Boolean(errores.email)}
              />
            </FormularioCampo>

            <FormularioCampo
              etiqueta="Contraseña"
              htmlFor="password"
              error={errores.password}
              required
            >
              <input
                id="password"
                type="password"
                autoComplete="current-password"
                value={contrasena}
                onChange={(evento) => establecerContrasena(evento.target.value)}
                className={campoClase(Boolean(errores.password))}
                aria-invalid={Boolean(errores.password)}
              />
            </FormularioCampo>

            <Boton type="submit" cargando={enviando} className="w-full">
              Ingresar
            </Boton>
          </form>

          <p className="mt-4 text-center text-xs text-slate-500">
            ¿Es cliente?{" "}
            <Link to="/atencion" className="text-blue-700 hover:underline">
              Consulte con nuestro asistente
            </Link>
          </p>
        </div>
      </main>
    </div>
  );
}
