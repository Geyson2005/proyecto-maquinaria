import { useState, type FormEvent } from "react";
import { Alert } from "../../components/Alert";
import { Button } from "../../components/Button";
import { FormField } from "../../components/FormField";
import { Modal } from "../../components/Modal";
import { createCategory, updateCategory } from "../../services/categoryService";
import type { Category } from "../../types/categories";
import { getErrorMessage, getFieldErrors } from "../../utils/errors";
import { fieldClass } from "../../utils/styles";
import { validateCategoryForm, type FieldErrors } from "../../utils/validators";

interface CategoryFormModalProps {
  category: Category | null;
  onClose: () => void;
  onSaved: (message: string) => void;
}

export function CategoryFormModal({
  category,
  onClose,
  onSaved,
}: CategoryFormModalProps) {
  const [name, setName] = useState(category?.name ?? "");
  const [description, setDescription] = useState(category?.description ?? "");
  const [errors, setErrors] = useState<FieldErrors>({});
  const [formError, setFormError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const isEdit = category !== null;

  async function handleSubmit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormError(null);

    const validation = validateCategoryForm(name);
    setErrors(validation);
    if (Object.keys(validation).length > 0) {
      return;
    }

    setSaving(true);
    try {
      const payload = { name: name.trim(), description: description.trim() };

      if (category === null) {
        await createCategory(payload);
      } else {
        await updateCategory(category.id, payload);
      }

      onSaved(
        isEdit
          ? "Categoría actualizada correctamente."
          : "Categoría creada correctamente.",
      );
    } catch (error) {
      const serverErrors = getFieldErrors(error);
      if (Object.keys(serverErrors).length > 0) {
        setErrors(serverErrors);
      } else {
        setFormError(getErrorMessage(error));
      }
      setSaving(false);
    }
  }

  return (
    <Modal
      title={isEdit ? "Editar categoría" : "Nueva categoría"}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose} disabled={saving}>
            Cancelar
          </Button>
          <Button type="submit" form="category-form" loading={saving}>
            {isEdit ? "Guardar cambios" : "Crear categoría"}
          </Button>
        </>
      }
    >
      <form
        id="category-form"
        onSubmit={handleSubmit}
        noValidate
        className="space-y-3"
      >
        {formError && <Alert variant="error">{formError}</Alert>}

        <FormField
          label="Nombre"
          htmlFor="category-name"
          error={errors.name}
          required
        >
          <input
            id="category-name"
            value={name}
            onChange={(event) => setName(event.target.value)}
            className={fieldClass(Boolean(errors.name))}
            aria-invalid={Boolean(errors.name)}
          />
        </FormField>

        <FormField
          label="Descripción"
          htmlFor="category-description"
          error={errors.description}
        >
          <textarea
            id="category-description"
            rows={3}
            value={description}
            onChange={(event) => setDescription(event.target.value)}
            className={fieldClass(Boolean(errors.description))}
          />
        </FormField>
      </form>
    </Modal>
  );
}
