import { useState, type FormEvent } from "react";
import { useNavigate, useSearchParams } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { FormularioCampo } from "../../components/FormularioCampo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { useConsultar } from "../../hooks/useConsultar";
import { listaEquipo } from "../../services/equipoServicio";
import { crearIncidencia } from "../../services/incidenciaServicio";
import type { EquipoListaParametros } from "../../types/equipo";
import type { IncidenciaFormularioValores } from "../../types/alquilerOperaciones";
import { obtenerErrorMensaje, obtenerCampoErrores } from "../../utils/errores";
import { aIncidenciaDatos } from "../../utils/operacionDatos";
import {
  OPCIONES_TIPO_INCIDENCIA,
  OPCIONES_GRAVEDAD,
} from "../../utils/operacionEstado";
import { validarIncidencia } from "../../utils/operacionValidadores";
import { tarjetaClase, campoClase } from "../../utils/estilos";
import type { CampoErrores } from "../../utils/validadores";

const PARAMETROS_EQUIPOS: EquipoListaParametros = { page: 1, per_page: 100 };

export function IncidenciaFormularioPagina() {
  const navegar = useNavigate();
  const [busquedaParametros] = useSearchParams();
  const equipos = useConsultar(listaEquipo, PARAMETROS_EQUIPOS);
  const [valores, establecerValores] = useState<IncidenciaFormularioValores>(() => ({
    equipo_id: busquedaParametros.get("equipo") ?? busquedaParametros.get("equipos") ?? busquedaParametros.get("equipment") ?? "",
    tipo: "",
    gravedad: "",
    descripcion: "",
  }));
  const [errores, establecerErrores] = useState<CampoErrores>({});
  const [formularioError, establecerFormularioError] = useState<string | null>(null);
  const [guardando, establecerGuardando] = useState(false);

  function actualizar<K extends keyof IncidenciaFormularioValores>(
    clave: K,
    valor: IncidenciaFormularioValores[K],
  ) {
    establecerValores((actual) => ({ ...actual, [clave]: valor }));
  }

  async function manejarEnviar(evento: FormEvent<HTMLFormElement>) {
    evento.preventDefault();
    establecerFormularioError(null);

    const validacion = validarIncidencia(valores);
    establecerErrores(validacion);
    if (Object.keys(validacion).length > 0) {
      return;
    }

    establecerGuardando(true);
    try {
      const incidencia = await crearIncidencia(aIncidenciaDatos(valores));

      navegar(`/incidencias/${incidencia.id}`, {
        state: { aviso: "Incidencia registrada correctamente." },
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
    <div>
      <PaginaEncabezado
        titulo="Registrar incidencia"
        rutaNavegacion={[
          { etiqueta: "Inicio", to: "/" },
          { etiqueta: "Incidencias", to: "/incidencias" },
          { etiqueta: "Nueva" },
        ]}
      />

      <form
        onSubmit={manejarEnviar}
        noValidate
        className={`${tarjetaClase} space-y-3 p-4`}
      >
        {formularioError && <Alerta variante="error">{formularioError}</Alerta>}
        <Alerta variante="informacion">
          Mientras la incidencia esté abierta o en revisión, el equipo no podrá
          reservarse ni alquilarse.
        </Alerta>

        <FormularioCampo
          etiqueta="Equipo"
          htmlFor="equipo_id"
          error={errores.equipo_id}
          required
        >
          <select
            id="equipo_id"
            value={valores.equipo_id}
            onChange={(evento) => actualizar("equipo_id", evento.target.value)}
            className={campoClase(Boolean(errores.equipo_id))}
            aria-invalid={Boolean(errores.equipo_id)}
          >
            <option value="">Seleccione el equipo</option>
            {equipos.datos?.data.map((fila) => (
              <option key={fila.id} value={String(fila.id)}>
                {`${fila.codigo} · ${fila.nombre}`}
              </option>
            ))}
          </select>
        </FormularioCampo>

        <div className="grid gap-3 sm:grid-cols-2">
          <FormularioCampo etiqueta="Tipo" htmlFor="tipo" error={errores.tipo} required>
            <select
              id="tipo"
              value={valores.tipo}
              onChange={(evento) =>
                actualizar("tipo", evento.target.value as IncidenciaFormularioValores["tipo"])
              }
              className={campoClase(Boolean(errores.tipo))}
              aria-invalid={Boolean(errores.tipo)}
            >
              <option value="">Seleccione el tipo</option>
              {OPCIONES_TIPO_INCIDENCIA.map((opcion) => (
                <option key={opcion.value} value={opcion.value}>
                  {opcion.etiqueta}
                </option>
              ))}
            </select>
          </FormularioCampo>

          <FormularioCampo
            etiqueta="Severidad"
            htmlFor="gravedad"
            error={errores.gravedad}
            required
          >
            <select
              id="gravedad"
              value={valores.gravedad}
              onChange={(evento) =>
                actualizar(
                  "gravedad",
                  evento.target.value as IncidenciaFormularioValores["gravedad"],
                )
              }
              className={campoClase(Boolean(errores.gravedad))}
              aria-invalid={Boolean(errores.gravedad)}
            >
              <option value="">Seleccione la severidad</option>
              {OPCIONES_GRAVEDAD.map((opcion) => (
                <option key={opcion.value} value={opcion.value}>
                  {opcion.etiqueta}
                </option>
              ))}
            </select>
          </FormularioCampo>
        </div>

        <FormularioCampo
          etiqueta="Descripción"
          htmlFor="descripcion"
          error={errores.descripcion}
          required
        >
          <textarea
            id="descripcion"
            rows={4}
            value={valores.descripcion}
            onChange={(evento) => actualizar("descripcion", evento.target.value)}
            className={campoClase(Boolean(errores.descripcion))}
            aria-invalid={Boolean(errores.descripcion)}
          />
        </FormularioCampo>

        <div className="flex justify-end gap-2 pt-2">
          <Boton
            variante="secundario"
            onClick={() => navegar("/incidencias")}
            disabled={guardando}
          >
            Cancelar
          </Boton>
          <Boton type="submit" cargando={guardando}>
            Registrar incidencia
          </Boton>
        </div>
      </form>
    </div>
  );
}
