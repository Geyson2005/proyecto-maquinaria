import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { useRecurso } from "../../hooks/useRecurso";
import { crearUsuario, obtenerUsuario, actualizarUsuario } from "../../services/usuarioServicio";
import type { InternoRol } from "../../types/autenticacion";
import type { UsuarioFormularioValores } from "../../types/usuarios";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { ROLES_INTERNOS, ETIQUETAS_ROL } from "../../utils/permisos";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import { validarUsuarioFormulario, type CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const VACIO: UsuarioFormularioValores = {
  nombre: "",
  email: "",
  rol: "encargado_alquileres",
  password: "",
};

interface PropiedadesUsuarioFormulario {
  inicial: UsuarioFormularioValores;
  usuarioId: number | null;
}

function UsuarioFormulario({ inicial, usuarioId }: PropiedadesUsuarioFormulario) {
  const navegar = useNavigate();
  const [valores, establecerValores] = useState<UsuarioFormularioValores>(inicial);
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);
  const esEditar = usuarioId !== null;

  function actualizar<K extends keyof UsuarioFormularioValores>(
    clave: K,
    valor: UsuarioFormularioValores[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const validacion = validarUsuarioFormulario(valores, esEditar);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const base = {
        nombre: valores.nombre.trim(),
        email: valores.email.trim(),
        rol: valores.rol,
      };

      if (usuarioId === null) {
        await crearUsuario({ ...base, password: valores.password });
      } else {
        await actualizarUsuario(usuarioId, base);
      }

      navegar("/usuarios", {
        state: {
          aviso: esEditar
            ? "Usuario actualizado correctamente."
            : "Usuario creado correctamente.",
        },
      });
    } catch (error) {
      const servidorErrores = obtenerCampoErrores(error);
      if (Object.keys(servidorErrores).length > 0) {
        establecerErrores(servidorErrores);
      } else {
        establecerFormularioError(obtenerErrorMensaje(error));
      }
      establecerGuardando(false);
    }
  }

  return (
    <form
      onSubmit={manejarEnviar}
      noValidate
      className={`${tarjetaClase} max-w-xl space-y-3 p-4`}
    >
      {formularioError && <Alerta variante="error">{formularioError}</Alerta>}

      <FormularioCampo
        etiqueta="Nombre completo"
        htmlFor="nombre"
        error={errores.nombre}
        required
      >
        <input
          id="nombre"
          value={valores.nombre}
          onChange={(evento) => actualizar("nombre", evento.target.value)}
          className={campoClase(Boolean(errores.nombre))}
          aria-invalid={Boolean(errores.nombre)}
        />
      </FormularioCampo>

      <FormularioCampo
        etiqueta="Correo electrónico"
        htmlFor="email"
        error={errores.email}
        required
      >
        <input
          id="email"
          type="email"
          value={valores.email}
          onChange={(evento) => actualizar("email", evento.target.value)}
          className={campoClase(Boolean(errores.email))}
          aria-invalid={Boolean(errores.email)}
        />
      </FormularioCampo>

      <FormularioCampo etiqueta="Rol" htmlFor="rol" error={errores.rol} required>
        <select
          id="rol"
          value={valores.rol}
          onChange={(evento) =>
            actualizar("rol", evento.target.value as InternoRol)
          }
          className={campoClase(Boolean(errores.rol))}
        >
          {ROLES_INTERNOS.map((rol) => (
            <option key={rol} value={rol}>
              {ETIQUETAS_ROL[rol]}
            </option>
          ))}
        </select>
      </FormularioCampo>

      {!esEditar && (
        <FormularioCampo
          etiqueta="Contraseña"
          htmlFor="password"
          error={errores.password}
          ayuda="Mínimo 8 caracteres, con letras y números."
          required
        >
          <input
            id="password"
            type="password"
            autoComplete="new-password"
            value={valores.password}
            onChange={(evento) => actualizar("password", evento.target.value)}
            className={campoClase(Boolean(errores.password))}
            aria-invalid={Boolean(errores.password)}
          />
        </FormularioCampo>
      )}

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/usuarios")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          {esEditar ? "Guardar cambios" : "Crear usuario"}
        </Boton>
      </div>
    </form>
  );
}

function CrearUsuario() {
  return (
    <div>
      <PaginaEncabezado
        titulo="Nuevo usuario"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Usuarios", to: "/usuarios" },
          { etiqueta: "Nuevo" },
        ]}
      />
      <UsuarioFormulario usuarioId={null} inicial={VACIO} />
    </div>
  );
}

function EditarUsuario({ id }: { id: number }) {
  const { datos, cargando, error } = useRecurso(obtenerUsuario, id);

  if (!Number.isInteger(id)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Editar usuario"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Usuarios", to: "/usuarios" },
          { etiqueta: "Editar" },
        ]}
      />
      {cargando && <p className="text-sm text-slate-500">Cargando usuario...</p>}
      {error && <Alerta variante="error">{error}</Alerta>}
      {datos && (
        <UsuarioFormulario
          key={datos.id}
          usuarioId={datos.id}
          inicial={{
            nombre: datos.nombre,
            email: datos.email,
            rol: datos.rol === "asistente" ? "encargado_alquileres" : datos.rol,
            password: "",
          }}
        />
      )}
    </div>
  );
}

export function UsuarioFormularioPagina() {
  const { id } = useParams();

  return id === undefined ? <CrearUsuario /> : <EditarUsuario id={Number(id)} />;
}
