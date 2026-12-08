import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { useRecurso } from "../../hooks/useRecurso";
import {
  crearCliente,
  obtenerCliente,
  actualizarCliente,
} from "../../services/clienteServicio";
import type { ClienteDatos, DocumentoTipo } from "../../types/clientes";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { TIPOS_DOCUMENTO } from "../../utils/etiquetas";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import { validarClienteFormulario, type CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

const VACIO: ClienteDatos = {
  tipo_documento: "dni",
  numero_documento: "",
  nombre: "",
  nombre_contacto: "",
  telefono: "",
  email: "",
  direccion: "",
  notas: "",
};

interface PropiedadesClienteFormulario {
  inicial: ClienteDatos;
  clienteId: number | null;
}

function ClienteFormulario({ inicial, clienteId }: PropiedadesClienteFormulario) {
  const navegar = useNavigate();
  const [valores, establecerValores] = useState<ClienteDatos>(inicial);
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);
  const esEditar = clienteId !== null;

  function actualizar<K extends keyof ClienteDatos>(
    clave: K,
    valor: ClienteDatos[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const validacion = validarClienteFormulario(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const datos: ClienteDatos = {
        ...valores,
        numero_documento: valores.numero_documento.trim(),
        nombre: valores.nombre.trim(),
        nombre_contacto: valores.nombre_contacto.trim(),
        telefono: valores.telefono.trim(),
        email: valores.email.trim(),
        direccion: valores.direccion.trim(),
        notas: valores.notas.trim(),
      };

      if (clienteId === null) {
        await crearCliente(datos);
      } else {
        await actualizarCliente(clienteId, datos);
      }

      navegar("/clientes", {
        state: {
          aviso: esEditar
            ? "Cliente actualizado correctamente."
            : "Cliente registrado correctamente.",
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
      className={`${tarjetaClase} space-y-3 p-4`}
    >
      {formularioError && <Alerta variante="error">{formularioError}</Alerta>}

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo
          etiqueta="Tipo de documento"
          htmlFor="tipo_documento"
          error={errores.tipo_documento}
          required
        >
          <select
            id="tipo_documento"
            value={valores.tipo_documento}
            onChange={(evento) =>
              actualizar("tipo_documento", evento.target.value as DocumentoTipo)
            }
            className={campoClase(Boolean(errores.tipo_documento))}
          >
            {TIPOS_DOCUMENTO.map((tipo) => (
              <option key={tipo.valor} value={tipo.valor}>
                {tipo.etiqueta}
              </option>
            ))}
          </select>
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Número de documento"
          htmlFor="numero_documento"
          error={errores.numero_documento}
          required
        >
          <input
            id="numero_documento"
            maxLength={20}
            value={valores.numero_documento}
            onChange={(evento) => actualizar("numero_documento", evento.target.value)}
            className={campoClase(Boolean(errores.numero_documento))}
            aria-invalid={Boolean(errores.numero_documento)}
          />
        </FormularioCampo>
      </div>

      <FormularioCampo
        etiqueta="Nombre o razón social"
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

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo
          etiqueta="Persona de contacto"
          htmlFor="nombre_contacto"
          error={errores.nombre_contacto}
        >
          <input
            id="nombre_contacto"
            value={valores.nombre_contacto}
            onChange={(evento) => actualizar("nombre_contacto", evento.target.value)}
            className={campoClase(Boolean(errores.nombre_contacto))}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Teléfono"
          htmlFor="telefono"
          error={errores.telefono}
          required
        >
          <input
            id="telefono"
            value={valores.telefono}
            onChange={(evento) => actualizar("telefono", evento.target.value)}
            className={campoClase(Boolean(errores.telefono))}
            aria-invalid={Boolean(errores.telefono)}
          />
        </FormularioCampo>
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo
          etiqueta="Correo electrónico"
          htmlFor="email"
          error={errores.email}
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

        <FormularioCampo etiqueta="Dirección" htmlFor="direccion" error={errores.direccion}>
          <input
            id="direccion"
            value={valores.direccion}
            onChange={(evento) => actualizar("direccion", evento.target.value)}
            className={campoClase(Boolean(errores.direccion))}
          />
        </FormularioCampo>
      </div>

      <FormularioCampo etiqueta="Notas" htmlFor="notas" error={errores.notas}>
        <textarea
          id="notas"
          rows={3}
          value={valores.notas}
          onChange={(evento) => actualizar("notas", evento.target.value)}
          className={campoClase(Boolean(errores.notas))}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/clientes")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          {esEditar ? "Guardar cambios" : "Registrar cliente"}
        </Boton>
      </div>
    </form>
  );
}

function CrearCliente() {
  return (
    <div>
      <PaginaEncabezado
        titulo="Nuevo cliente"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Clientes", to: "/clientes" },
          { etiqueta: "Nuevo" },
        ]}
      />
      <ClienteFormulario clienteId={null} inicial={VACIO} />
    </div>
  );
}

function EditarCliente({ id }: { id: number }) {
  const { datos, cargando, error } = useRecurso(obtenerCliente, id);

  if (!Number.isInteger(id)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Editar cliente"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Clientes", to: "/clientes" },
          { etiqueta: "Editar" },
        ]}
      />
      {cargando && <p className="text-sm text-slate-500">Cargando cliente...</p>}
      {error && <Alerta variante="error">{error}</Alerta>}
      {datos && (
        <ClienteFormulario
          key={datos.id}
          clienteId={datos.id}
          inicial={{
            tipo_documento: datos.tipo_documento,
            numero_documento: datos.numero_documento,
            nombre: datos.nombre,
            nombre_contacto: datos.nombre_contacto ?? "",
            telefono: datos.telefono,
            email: datos.email ?? "",
            direccion: datos.direccion ?? "",
            notas: datos.notas ?? "",
          }}
        />
      )}
    </div>
  );
}

export function ClienteFormularioPagina() {
  const { id } = useParams();

  return id === undefined ? (
    <CrearCliente />
  ) : (
    <EditarCliente id={Number(id)} />
  );
}
