import { useMemo, useState } from "react";
import { Link, useLocation } from "react-router";
import { Alerta } from "../../components/Alerta";
import { Boton } from "../../components/Boton";
import { ConfirmacionDialogo } from "../../components/ConfirmacionDialogo";
import { PaginaEncabezado } from "../../components/PaginaEncabezado";
import { Paginacion } from "../../components/Paginacion";
import { EstadoInsignia } from "../../components/EstadoInsignia";
import { TablaMensaje } from "../../components/TablaMensaje";
import { useValorDiferido } from "../../hooks/useValorDiferido";
import { useLista } from "../../hooks/useLista";
import {
  listaClientes,
  establecerClienteActivo,
} from "../../services/clienteServicio";
import type { ActivoFiltro } from "../../types/api";
import type {
  Cliente,
  ClienteListaParametros,
  DocumentoTipo,
} from "../../types/clientes";
import { obtenerErrorMensaje } from "../../utils/errores";
import { TIPOS_DOCUMENTO } from "../../utils/etiquetas";
import {
  tarjetaClase,
  campoClase,
  enlaceBotonClase,
  enlacePequenoClase,
  claseCelda,
  claseEncabezado,
} from "../../utils/estilos";

const POR_PAGINA = 15;

interface Aviso {
  tipo: "exito" | "error";
  texto: string;
}

export function ClientesPagina() {
  const ubicacion = useLocation();
  const [busqueda, establecerBusqueda] = useState("");
  const [activo, establecerActivo] = useState<ActivoFiltro>("");
  const [documentoTipo, establecerDocumentoTipo] = useState<DocumentoTipo | "">("");
  const [pagina, establecerPagina] = useState(1);
  const [aviso, establecerAviso] = useState<Aviso | null>(() => {
    const texto = (ubicacion.state as { aviso?: string } | null)?.aviso;
    return texto ? { tipo: "exito", texto } : null;
  });
  const [aDesactivar, establecerADesactivar] = useState<Cliente | null>(null);
  const [ocupado, establecerOcupado] = useState(false);

  const diferidoBusqueda = useValorDiferido(busqueda);

  const parametros = useMemo<ClienteListaParametros>(
    () => ({
      page: pagina,
      per_page: POR_PAGINA,
      busqueda: diferidoBusqueda.trim(),
      esta_activo: activo,
      tipo_documento: documentoTipo,
    }),
    [pagina, diferidoBusqueda, activo, documentoTipo],
  );

  const { datos, cargando, error, recargar } = useLista(listaClientes, parametros);

  async function cambiarEstado(cliente: Cliente, activar: boolean) {
    establecerOcupado(true);
    try {
      await establecerClienteActivo(cliente.id, activar);
      establecerAviso({
        tipo: "exito",
        texto: activar
          ? `Cliente ${cliente.nombre} reactivado.`
          : `Cliente ${cliente.nombre} desactivado.`,
      });
      recargar();
    } catch (errorCapturado) {
      establecerAviso({ tipo: "error", texto: obtenerErrorMensaje(errorCapturado) });
    } finally {
      establecerOcupado(false);
      establecerADesactivar(null);
    }
  }

  const filas = datos?.data ?? [];

  return (
    <div>
      <PaginaEncabezado
        titulo="Clientes"
        rutaNavegacion={[{ etiqueta: "Inicio", to: "/" }, { etiqueta: "Clientes" }]}
        acciones={
          <Link to="/clientes/nuevo" className={enlaceBotonClase}>
            Nuevo cliente
          </Link>
        }
      />

      {aviso && (
        <div className="mb-3">
          <Alerta variante={aviso.tipo} alCerrar={() => establecerAviso(null)}>
            {aviso.texto}
          </Alerta>
        </div>
      )}

      <div className="mb-3 grid gap-2 sm:grid-cols-3">
        <input
          type="search"
          value={busqueda}
          onChange={(evento) => {
            establecerBusqueda(evento.target.value);
            establecerPagina(1);
          }}
          placeholder="Buscar por nombre o documento"
          aria-label="Buscar clientes"
          className={campoClase(false)}
        />
        <select
          value={documentoTipo}
          onChange={(evento) => {
            establecerDocumentoTipo(evento.target.value as DocumentoTipo | "");
            establecerPagina(1);
          }}
          aria-label="Filtrar por tipo de documento"
          className={campoClase(false)}
        >
          <option value="">Todos los documentos</option>
          {TIPOS_DOCUMENTO.map((tipo) => (
            <option key={tipo.valor} value={tipo.valor}>
              {tipo.etiqueta}
            </option>
          ))}
        </select>
        <select
          value={activo}
          onChange={(evento) => {
            establecerActivo(evento.target.value as ActivoFiltro);
            establecerPagina(1);
          }}
          aria-label="Filtrar por estado"
          className={campoClase(false)}
        >
          <option value="">Todos los estados</option>
          <option value="1">Activos</option>
          <option value="0">Inactivos</option>
        </select>
      </div>

      <div className={tarjetaClase}>
        <div className="overflow-x-auto">
          <table className="min-w-full divide-y divide-slate-200 text-sm">
            <thead className="bg-slate-50">
              <tr>
                <th className={claseEncabezado}>Documento</th>
                <th className={claseEncabezado}>Nombre</th>
                <th className={claseEncabezado}>Teléfono</th>
                <th className={claseEncabezado}>Correo</th>
                <th className={claseEncabezado}>Estado</th>
                <th className={claseEncabezado}>Acciones</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {error && (
                <TablaMensaje colSpan={6} tono="error">
                  {error}
                </TablaMensaje>
              )}
              {!error && cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>Cargando clientes...</TablaMensaje>
              )}
              {!error && !cargando && filas.length === 0 && (
                <TablaMensaje colSpan={6}>
                  No se encontraron clientes.
                </TablaMensaje>
              )}
              {!error &&
                filas.map((fila) => (
                  <tr key={fila.id}>
                    <td className={`${claseCelda} whitespace-nowrap`}>
                      <span className="text-xs text-slate-500">
                        {fila.etiqueta_tipo_documento}
                      </span>{" "}
                      {fila.numero_documento}
                    </td>
                    <td className={claseCelda}>{fila.nombre}</td>
                    <td className={claseCelda}>{fila.telefono}</td>
                    <td className={claseCelda}>{fila.email ?? "—"}</td>
                    <td className={claseCelda}>
                      <EstadoInsignia
                        variante={fila.esta_activo ? "exito" : "error"}
                      >
                        {fila.esta_activo ? "Activo" : "Inactivo"}
                      </EstadoInsignia>
                    </td>
                    <td className={claseCelda}>
                      <div className="flex gap-2">
                        <Link
                          to={`/clientes/${fila.id}`}
                          className={enlacePequenoClase}
                        >
                          Ver
                        </Link>
                        <Link
                          to={`/clientes/${fila.id}/editar`}
                          className={enlacePequenoClase}
                        >
                          Editar
                        </Link>
                        {fila.esta_activo ? (
                          <Boton
                            tamano="sm"
                            variante="secundario"
                            disabled={ocupado}
                            onClick={() => establecerADesactivar(fila)}
                          >
                            Desactivar
                          </Boton>
                        ) : (
                          <Boton
                            tamano="sm"
                            variante="secundario"
                            disabled={ocupado}
                            onClick={() => cambiarEstado(fila, true)}
                          >
                            Reactivar
                          </Boton>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
            </tbody>
          </table>
        </div>
        {datos && (
          <Paginacion
            meta={datos.meta}
            alPaginaCambiar={establecerPagina}
            disabled={cargando}
          />
        )}
      </div>

      {aDesactivar && (
        <ConfirmacionDialogo
          titulo="Desactivar cliente"
          mensaje={`El cliente ${aDesactivar.nombre} dejará de ofrecerse en nuevas operaciones, pero su historial se conservará. ¿Desea continuar?`}
          confirmacionEtiqueta="Desactivar"
          peligro
          cargando={ocupado}
          alConfirmacion={() => cambiarEstado(aDesactivar, false)}
          alCancelar={() => establecerADesactivar(null)}
        />
      )}
    </div>
  );
}
