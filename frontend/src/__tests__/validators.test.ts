import { describe, expect, it } from "vitest";
import {
  validateCategoryForm,
  validateDocument,
  validateEmail,
  validateLogin,
  validatePassword,
} from "../utils/validators";

describe("validateDocument", () => {
  it("acepta documentos con el formato de su tipo", () => {
    expect(validateDocument("dni", "12345678")).toBeNull();
    expect(validateDocument("ruc", "20123456789")).toBeNull();
    expect(validateDocument("ce", "ab1234567")).toBeNull();
    expect(validateDocument("passport", "A12345")).toBeNull();
  });

  it("rechaza documentos con formato inválido", () => {
    expect(validateDocument("dni", "1234567")).toMatch(/8 dígitos/);
    expect(validateDocument("ruc", "1234567890")).toMatch(/11 dígitos/);
    expect(validateDocument("ce", "ABC12")).not.toBeNull();
    expect(validateDocument("passport", "A1")).not.toBeNull();
  });

  it("exige el número de documento", () => {
    expect(validateDocument("dni", "   ")).toBe(
      "El número de documento es obligatorio.",
    );
  });
});

describe("validatePassword", () => {
  it("exige longitud, letras y números", () => {
    expect(validatePassword("")).not.toBeNull();
    expect(validatePassword("corta1")).toMatch(/8 caracteres/);
    expect(validatePassword("sinnumeros")).toMatch(/número/);
    expect(validatePassword("12345678")).toMatch(/letra/);
    expect(validatePassword("Clave12345")).toBeNull();
  });
});

describe("validateEmail", () => {
  it("valida el formato", () => {
    expect(validateEmail("")).toMatch(/obligatorio/);
    expect(validateEmail("no-es-correo")).toMatch(/válido/);
    expect(validateEmail(" ana@example.test ")).toBeNull();
  });

  it("permite vacío cuando es opcional", () => {
    expect(validateEmail("", false)).toBeNull();
  });
});

describe("validateLogin y validateCategoryForm", () => {
  it("devuelve errores por campo", () => {
    expect(Object.keys(validateLogin("", ""))).toEqual(["email", "password"]);
    expect(validateLogin("ana@example.test", "x")).toEqual({});
    expect(validateCategoryForm("ab")).toHaveProperty("name");
    expect(validateCategoryForm("Excavadoras")).toEqual({});
  });
});
