import { describe, expect, it } from "vitest";
import {
  validarCategoriaFormulario,
  validarDocumento,
  validarCorreo,
  validarInicioSesion,
  validarContrasena,
} from "../utils/validadores";

describe("validateDocument", () => {
  it("acepta documentos con el formato de su tipo", () => {
    expect(validarDocumento("dni", "12345678")).toBeNull();
    expect(validarDocumento("ruc", "20123456789")).toBeNull();
    expect(validarDocumento("ce", "ab1234567")).toBeNull();
    expect(validarDocumento("pasaporte", "A12345")).toBeNull();
  });

  it("rechaza documentos con formato inválido", () => {
    expect(validarDocumento("dni", "1234567")).toMatch(/8 dígitos/);
    expect(validarDocumento("ruc", "1234567890")).toMatch(/11 dígitos/);
    expect(validarDocumento("ce", "ABC12")).not.toBeNull();
    expect(validarDocumento("pasaporte", "A1")).not.toBeNull();
  });

  it("exige el número de documento", () => {
    expect(validarDocumento("dni", "   ")).toBe(
      "El número de documento es obligatorio.",
    );
  });
});

describe("validatePassword", () => {
  it("exige longitud, letras y números", () => {
    expect(validarContrasena("")).not.toBeNull();
    expect(validarContrasena("corta1")).toMatch(/8 caracteres/);
    expect(validarContrasena("sinnumeros")).toMatch(/número/);
    expect(validarContrasena("12345678")).toMatch(/letra/);
    expect(validarContrasena("Clave12345")).toBeNull();
  });
});

describe("validateEmail", () => {
  it("valida el formato", () => {
    expect(validarCorreo("")).toMatch(/obligatorio/);
    expect(validarCorreo("no-es-correo")).toMatch(/válido/);
    expect(validarCorreo(" ana@example.test ")).toBeNull();
  });

  it("permite vacío cuando es opcional", () => {
    expect(validarCorreo("", false)).toBeNull();
  });
});

describe("validateLogin y validateCategoryForm", () => {
  it("devuelve errores por campo", () => {
    expect(Object.keys(validarInicioSesion("", ""))).toEqual(["email", "password"]);
    expect(validarInicioSesion("ana@example.test", "x")).toEqual({});
    expect(validarCategoriaFormulario("ab")).toHaveProperty("nombre");
    expect(validarCategoriaFormulario("Excavadoras")).toEqual({});
  });
});
