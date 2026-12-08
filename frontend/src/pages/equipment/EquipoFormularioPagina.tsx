import { useState, type FormEvent } from "react";
import { useNavigate, useParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { useConsultar } from "../../hooks/useConsultar";
import { useRecurso } from "../../hooks/useRecurso";
import { listaCategorias } from "../../services/categoriaServicio";
import {
  crearEquipo,
  obtenerEquipo,
  actualizarEquipo,
} from "../../services/equipoServicio";
import type { CategoriaListaParametros } from "../../types/categorias";
import type {
  EquipoCategoriaReferencia,
  EquipoFormularioValores,
  EquipoDatos,
} from "../../types/equipo";
import { validarEquipoFormulario } from "../../utils/equipoValidadores";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";
import { NoEncontradoPagina } from "../NoEncontradoPagina";

// El selector solo ofrece categorías activas.
const PARAMETROS_CATEGORIAS_ACTIVAS: CategoriaListaParametros = {
  esta_activo: "1",
  per_page: 100,
};

const VACIO: EquipoFormularioValores = {
  codigo: "",
  nombre: "",
  categoria_id: "",
  marca: "",
  modelo: "",
  numero_serie: "",
  descripcion: "",
  ubicacion: "",
  tarifa_diaria: "",
};

function aDatos(valores: EquipoFormularioValores): EquipoDatos {
  const tarifa = valores.tarifa_diaria.trim();
  const serie = valores.numero_serie.trim();
  const descripcion = valores.descripcion.trim();

  return {
    codigo: valores.codigo.trim().toUpperCase(),
    nombre: valores.nombre.trim(),
    categoria_id: Number(valores.categoria_id),
    marca: valores.marca.trim(),
    modelo: valores.modelo.trim(),
    numero_serie: serie === "" ? null : serie,
    descripcion: descripcion === "" ? null : descripcion,
    ubicacion: valores.ubicacion.trim(),
    tarifa_diaria: tarifa === "" ? null : Number(tarifa.replace(",", ".")),
  };
}

interface PropiedadesEquipoFormulario {
  inicial: EquipoFormularioValores;
  equipoId: number | null;

  actualCategoria: EquipoCategoriaReferencia | null;
}

function EquipoFormulario({
  inicial,
  equipoId,
  actualCategoria,
}: PropiedadesEquipoFormulario) {
  const navegar = useNavigate();
  const categorias = useConsultar(listaCategorias, PARAMETROS_CATEGORIAS_ACTIVAS);
  const [valores, establecerValores] = useState<EquipoFormularioValores>(inicial);
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);
  const esEditar = equipoId !== null;

  const opciones = (categorias.datos?.data ?? []).map((categoria) => ({
    id: categoria.id,
    etiqueta: categoria.nombre,
  }));

  if (
    actualCategoria &&
    !opciones.some((opcion) => opcion.id === actualCategoria.id)
  ) {
    opciones.push({
      id: actualCategoria.id,
      etiqueta:
        actualCategoria.esta_activo === false
          ? `${actualCategoria.nombre} (inactiva)`
          : actualCategoria.nombre,
    });
  }

  function actualizar<K extends keyof EquipoFormularioValores>(
    clave: K,
    valor: EquipoFormularioValores[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const validacion = validarEquipoFormulario(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const datos = aDatos(valores);

      if (equipoId === null) {
        await crearEquipo(datos);
      } else {
        await actualizarEquipo(equipoId, datos);
      }

      navegar("/equipos", {
        state: {
          aviso: esEditar
            ? "Equipo actualizado correctamente."
            : "Equipo registrado correctamente.",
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
        <FormularioCampo etiqueta="Código" htmlFor="codigo" error={errores.codigo} required>
          <input
            id="codigo"
            value={valores.codigo}
            onChange={(evento) => actualizar("codigo", evento.target.value)}
            className={campoClase(Boolean(errores.codigo))}
            aria-invalid={Boolean(errores.codigo)}
          />
        </FormularioCampo>

        <FormularioCampo etiqueta="Nombre" htmlFor="nombre" error={errores.nombre} required>
          <input
            id="nombre"
            value={valores.nombre}
            onChange={(evento) => actualizar("nombre", evento.target.value)}
            className={campoClase(Boolean(errores.nombre))}
            aria-invalid={Boolean(errores.nombre)}
          />
        </FormularioCampo>
      </div>

      <FormularioCampo
        etiqueta="Categoría"
        htmlFor="categoria_id"
        error={errores.categoria_id}
        required
      >
        <select
          id="categoria_id"
          value={valores.categoria_id}
          onChange={(evento) => actualizar("categoria_id", evento.target.value)}
          className={campoClase(Boolean(errores.categoria_id))}
          aria-invalid={Boolean(errores.categoria_id)}
        >
          <option value="">Seleccione una categoría</option>
          {opciones.map((opcion) => (
            <option key={opcion.id} value={String(opcion.id)}>
              {opcion.etiqueta}
            </option>
          ))}
        </select>
      </FormularioCampo>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo etiqueta="Marca" htmlFor="marca" error={errores.marca} required>
          <input
            id="marca"
            value={valores.marca}
            onChange={(evento) => actualizar("marca", evento.target.value)}
            className={campoClase(Boolean(errores.marca))}
            aria-invalid={Boolean(errores.marca)}
          />
        </FormularioCampo>

        <FormularioCampo etiqueta="Modelo" htmlFor="modelo" error={errores.modelo} required>
          <input
            id="modelo"
            value={valores.modelo}
            onChange={(evento) => actualizar("modelo", evento.target.value)}
            className={campoClase(Boolean(errores.modelo))}
            aria-invalid={Boolean(errores.modelo)}
          />
        </FormularioCampo>
      </div>

      <div className="grid gap-3 sm:grid-cols-2">
        <FormularioCampo
          etiqueta="Número de serie"
          htmlFor="numero_serie"
          error={errores.numero_serie}
          ayuda="Opcional. Si se indica, no puede repetirse."
        >
          <input
            id="numero_serie"
            value={valores.numero_serie}
            onChange={(evento) => actualizar("numero_serie", evento.target.value)}
            className={campoClase(Boolean(errores.numero_serie))}
            aria-invalid={Boolean(errores.numero_serie)}
          />
        </FormularioCampo>

        <FormularioCampo
          etiqueta="Ubicación"
          htmlFor="ubicacion"
          error={errores.ubicacion}
          required
        >
          <input
            id="ubicacion"
            value={valores.ubicacion}
            onChange={(evento) => actualizar("ubicacion", evento.target.value)}
            className={campoClase(Boolean(errores.ubicacion))}
            aria-invalid={Boolean(errores.ubicacion)}
          />
        </FormularioCampo>
      </div>

      <FormularioCampo
        etiqueta="Tarifa diaria"
        htmlFor="tarifa_diaria"
        error={errores.tarifa_diaria}
        ayuda="Opcional."
      >
        <input
          id="tarifa_diaria"
          inputMode="decimal"
          value={valores.tarifa_diaria}
          onChange={(evento) => actualizar("tarifa_diaria", evento.target.value)}
          className={campoClase(Boolean(errores.tarifa_diaria))}
          aria-invalid={Boolean(errores.tarifa_diaria)}
        />
      </FormularioCampo>

      <FormularioCampo
        etiqueta="Descripción"
        htmlFor="descripcion"
        error={errores.descripcion}
      >
        <textarea
          id="descripcion"
          rows={3}
          value={valores.descripcion}
          onChange={(evento) => actualizar("descripcion", evento.target.value)}
          className={campoClase(Boolean(errores.descripcion))}
        />
      </FormularioCampo>

      <div className="flex justify-end gap-2 pt-2">
        <Boton
          variante="secundario"
          onClick={() => navegar("/equipos")}
          disabled={guardando}
        >
          Cancelar
        </Boton>
        <Boton type="submit" cargando={guardando}>
          {esEditar ? "Guardar cambios" : "Registrar equipo"}
        </Boton>
      </div>
    </form>
  );
}

function CrearEquipo() {
  return (
    <div>
      <PaginaEncabezado
        titulo="Nuevo equipo"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Equipos", to: "/equipos" },
          { etiqueta: "Nuevo" },
        ]}
      />
      <EquipoFormulario
        equipoId={null}
        inicial={VACIO}
        actualCategoria={null}
      />
    </div>
  );
}

function EditarEquipo({ id }: { id: number }) {
  const { datos, cargando, error } = useRecurso(obtenerEquipo, id);

  if (!Number.isInteger(id)) {
    return <NoEncontradoPagina />;
  }

  return (
    <div>
      <PaginaEncabezado
        titulo="Editar equipo"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Equipos", to: "/equipos" },
          { etiqueta: "Editar" },
        ]}
      />
      {cargando && <p className="text-sm text-slate-500">Cargando equipo...</p>}
      {error && <Alerta variante="error">{error}</Alerta>}
      {datos && (
        <EquipoFormulario
          key={datos.id}
          equipoId={datos.id}
          actualCategoria={datos.categoria ?? null}
          inicial={{
            codigo: datos.codigo,
            nombre: datos.nombre,
            categoria_id: String(datos.categoria_id),
            marca: datos.marca,
            modelo: datos.modelo,
            numero_serie: datos.numero_serie ?? "",
            descripcion: datos.descripcion ?? "",
            ubicacion: datos.ubicacion,
            tarifa_diaria: datos.tarifa_diaria ?? "",
          }}
        />
      )}
    </div>
  );
}

export function EquipoFormularioPagina() {
  const { id } = useParams();

  return id === undefined ? (
    <CrearEquipo />
  ) : (
    <EditarEquipo id={Number(id)} />
  );
}
