/**
 * @file Ejemplo 2. Añadir un tipo de pregunta propio (`email`) sin tocar el motor: se extiende
 * `BaseQuestionType` y se pasa en el registro de tipos. En el servidor hay que registrar el
 * mismo tipo, con el mismo nombre y comportamiento (ver el ejemplo de PHP).
 */
import {
  BaseQuestionType,
  questionTypeRegistry,
  readDefinition,
  validateForm,
  type QuestionBase,
  type ValidationError,
} from '../../ts/src/index.js';

/** Dirección de correo electrónico, con un código de error propio (`INVALID_EMAIL`). */
class EmailType extends BaseQuestionType {
  readonly name = 'email';

  validate(value: unknown, _question: QuestionBase, path: string): ValidationError[] {
    if (typeof value === 'string' && /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) return [];
    return [{ code: 'INVALID_EMAIL', path, message: 'Indique una dirección de correo válida.', parameters: {} }];
  }

  override normalize(value: unknown): unknown {
    return typeof value === 'string' ? value.trim().toLowerCase() : value;
  }
}

/**
 * Ejecuta el ejemplo.
 *
 * @returns Las líneas que escribe el ejemplo.
 */
export function run(): string[] {
  const types = questionTypeRegistry(new EmailType());
  const definition = readDefinition(`
    // Formulario de contacto: usa el tipo propio \`email\`.
    {
      format: 1,
      sections: [{
        title: 'Contacto',
        elements: [
          { key: 'name', type: 'short_text', label: 'Nombre', required: true },
          { key: 'email', type: 'email', label: 'Correo', required: true },
        ],
      }],
    }`);

  return ['persona@example.invalid', 'no-es-un-correo'].map((email) => {
    const errors = validateForm(definition, { name: 'Ana', email }, { types });
    return `${email}: ${errors.length === 0 ? 'correcto' : `[${errors[0]!.code}] ${errors[0]!.message}`}`;
  });
}
