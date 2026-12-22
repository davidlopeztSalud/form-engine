/**
 * @file Tipos de pregunta que trae el motor, todos en su versión 1. Se comportan igual que
 * los del servidor: los dos pasan los casos de `spec/validation`.
 */
import type { QuestionBase } from '../types/definition.js';
import { ErrorCode, type ValidationError } from '../validation/validationError.js';
import {
  BaseQuestionType,
  isNumber,
  isPlainObject,
  type ExportColumn,
  type QuestionType,
  type QuestionTypeRegistry,
  type ValidationContext,
} from './questionType.js';

/** Opción de una pregunta `choice`. */
interface ChoiceOption {
  value: string;
  label: string;
}

/**
 * Texto corto (`short_text`) o largo (`long_text`). Parámetro: `maxLength`, contado en
 * caracteres (puntos de código). Al normalizar se quitan los espacios de los extremos.
 */
export class TextType extends BaseQuestionType {
  /** @param name - `short_text` o `long_text`. */
  constructor(readonly name: 'short_text' | 'long_text') {
    super();
  }

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    if (typeof value !== 'string') return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    const max = question['maxLength'];
    if (Number.isInteger(max) && [...value].length > (max as number)) {
      return [context.error(ErrorCode.Length, path, 'max_length', { max: max as number })];
    }
    return [];
  }

  override normalize(value: unknown): unknown {
    return typeof value === 'string' ? value.trim() : value;
  }
}

/**
 * Número de decimales con la representación más corta del número (0.1 tiene uno y 1.0 ninguno).
 *
 * @param value - Número.
 * @returns Decimales.
 */
export function decimalsOf(value: number): number {
  if (Number.isInteger(value)) return 0;
  let text = String(value).toLowerCase();
  let exponent = 0;
  if (text.includes('e')) {
    const [mantissa, exp] = text.split('e') as [string, string];
    text = mantissa;
    exponent = Number(exp);
  }
  const dot = text.indexOf('.');
  const fraction = dot === -1 ? '' : text.slice(dot + 1).replace(/0+$/, '');
  return Math.max(0, fraction.length - exponent);
}

/** Número (`number`). Parámetros: `min`, `max` y `decimals`. Un número escrito como texto no vale. */
export class NumberType extends BaseQuestionType {
  readonly name = 'number';

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    if (!isNumber(value)) return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    const { decimals, min, max } = question;
    if (Number.isInteger(decimals) && decimalsOf(value) > (decimals as number)) {
      return [context.error(ErrorCode.InvalidType, path, 'decimals', { decimals: decimals as number })];
    }
    if (isNumber(min) && value < min) return [context.error(ErrorCode.OutOfRange, path, 'min', { min })];
    if (isNumber(max) && value > max) return [context.error(ErrorCode.OutOfRange, path, 'max', { max })];
    return [];
  }

  override hasStatistics(): boolean {
    return true;
  }
}

/** Fecha (`date`), siempre como texto `aaaa-mm-dd` y de calendario válida. */
export class DateType extends BaseQuestionType {
  readonly name = 'date';

  validate(value: unknown, _question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    const match = typeof value === 'string' ? /^(\d{4})-(\d{2})-(\d{2})$/.exec(value) : null;
    if (match === null) return [context.error(ErrorCode.InvalidType, path, 'date')];
    const [year, month, day] = [Number(match[1]), Number(match[2]), Number(match[3])];
    const leap = (year % 4 === 0 && year % 100 !== 0) || year % 400 === 0;
    const days = [31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][month - 1];
    if (days === undefined || day < 1 || day > days) return [context.error(ErrorCode.InvalidType, path, 'date')];
    return [];
  }
}

/** Sí o no (`yes_no`): la respuesta es `true` o `false`. */
export class YesNoType extends BaseQuestionType {
  readonly name = 'yes_no';

  validate(value: unknown, _question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    return typeof value === 'boolean' ? [] : [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
  }

  override hasStatistics(): boolean {
    return true;
  }
}

/**
 * Selección entre opciones fijas (`choice`). Con `multiple: true` la respuesta es una lista
 * sin repetir; si no, un solo valor. Cada valor es el `value` de una de sus `options`.
 */
export class ChoiceType extends BaseQuestionType {
  readonly name = 'choice';

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    const allowed = ((question['options'] as ChoiceOption[] | undefined) ?? []).map((option) => String(option.value));
    const values = question['multiple'] === true ? value : [value];
    if (!Array.isArray(values) || !values.every((item) => typeof item === 'string')) {
      return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    }
    const errors = values
      .filter((item) => !allowed.includes(item))
      .map((item) => context.error(ErrorCode.InvalidOption, path, 'invalid_option', { option: item }));
    if (errors.length === 0 && new Set(values).size !== values.length) {
      errors.push(context.error(ErrorCode.InvalidOption, path, 'duplicate_option'));
    }
    return errors;
  }

  override hasStatistics(): boolean {
    return true;
  }
}

/**
 * Opción de un catálogo de la aplicación (`catalog`): su identificador (texto o número
 * entero), o una lista sin repetir con `multiple: true`. Que la opción exista y esté
 * vinculada a las respuestas de las que depende lo comprueba el adaptador del catálogo.
 */
export class CatalogType extends BaseQuestionType {
  readonly name = 'catalog';

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    const values = question['multiple'] === true ? value : [value];
    if (!Array.isArray(values) || !values.every((item) => typeof item === 'string' || Number.isInteger(item))) {
      return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    }
    const keys = values.map((item) => `${typeof item}:${String(item)}`);
    if (new Set(keys).size !== keys.length) return [context.error(ErrorCode.InvalidOption, path, 'duplicate_option')];
    return [];
  }

  override hasStatistics(): boolean {
    return true;
  }
}

/**
 * Tabla (`table`): lista de filas con una respuesta por columna. Cada columna es una pregunta
 * de cualquier tipo y se valida con su tipo, con la ruta `clave[fila].columna` (filas desde 0).
 * Parámetros: `columns`, `minRows` y `maxRows`. En las filas, las columnas solo admiten `required`.
 */
export class TableType extends BaseQuestionType {
  readonly name = 'table';

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    if (!Array.isArray(value) || !value.every(isPlainObject)) {
      return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    }
    const errors: ValidationError[] = [];
    const { minRows, maxRows } = question;
    if (Number.isInteger(minRows) && value.length < (minRows as number)) {
      errors.push(context.error(ErrorCode.OutOfRange, path, 'min_rows', { minRows: minRows as number }));
    }
    if (Number.isInteger(maxRows) && value.length > (maxRows as number)) {
      errors.push(context.error(ErrorCode.OutOfRange, path, 'max_rows', { maxRows: maxRows as number }));
    }
    const columns = (question['columns'] as QuestionBase[] | undefined) ?? [];
    value.forEach((row, index) => {
      for (const column of columns) {
        const cellPath = `${path}[${index}].${column.key}`;
        errors.push(...context.validateValue(row[column.key], column, cellPath, column.required === true));
      }
    });
    return errors;
  }

  override exportColumns(question: QuestionBase): ExportColumn[] {
    return ((question['columns'] as QuestionBase[] | undefined) ?? []).map((column) => ({
      key: `${question.key}.${column.key}`,
      label: `${question.label} · ${column.label}`,
    }));
  }
}

/** Archivo que la aplicación ya ha recibido: nombre, tamaño en bytes y tipo MIME. */
export interface FileAnswer {
  name: string;
  size: number;
  type: string;
}

/**
 * Archivos pedidos en una pregunta (`file`): la lista de `{ name, size, type }` de los archivos
 * recibidos. El motor solo comprueba los límites. Parámetros: `maxFiles`, `maxMb` y `types`;
 * sin ellos se usan los de la configuración (`attachments`).
 */
export class FileType extends BaseQuestionType {
  readonly name = 'file';

  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[] {
    const isFile = (file: unknown): file is FileAnswer =>
      isPlainObject(file) &&
      typeof file['name'] === 'string' &&
      Number.isInteger(file['size']) &&
      (file['size'] as number) >= 0 &&
      typeof file['type'] === 'string';
    if (!Array.isArray(value) || !value.every(isFile)) {
      return [context.error(ErrorCode.InvalidType, path, 'invalid_type')];
    }
    const maxFiles = (question['maxFiles'] as number | undefined) ?? context.config.attachments.maxFiles;
    const maxMb = (question['maxMb'] as number | undefined) ?? context.config.attachments.maxMb;
    const types = (question['types'] as readonly string[] | undefined) ?? context.config.attachments.types;

    const errors: ValidationError[] = [];
    if (value.length > maxFiles) errors.push(context.error(ErrorCode.InvalidAttachment, path, 'max_files', { maxFiles }));
    value.forEach((file, index) => {
      const filePath = `${path}[${index}]`;
      if (file.size > maxMb * 1024 * 1024) {
        errors.push(context.error(ErrorCode.InvalidAttachment, filePath, 'file_size', { maxMb }));
      }
      if (!types.includes(file.type)) {
        errors.push(context.error(ErrorCode.InvalidAttachment, filePath, 'file_type', { type: file.type }));
      }
    });
    return errors;
  }

  override exportColumns(): ExportColumn[] {
    return [];
  }
}

/** Tipos de pregunta que trae el motor. */
export const builtinQuestionTypes: readonly QuestionType[] = [
  new TextType('short_text'),
  new TextType('long_text'),
  new NumberType(),
  new DateType(),
  new YesNoType(),
  new ChoiceType(),
  new CatalogType(),
  new TableType(),
  new FileType(),
];

/**
 * Registro de tipos con los que trae el motor más los que añada la aplicación. Un tipo
 * añadido con el mismo nombre que uno incluido lo sustituye.
 *
 * @param extra - Tipos propios de la aplicación.
 * @returns Registro por nombre.
 */
export function questionTypeRegistry(...extra: QuestionType[]): QuestionTypeRegistry {
  return new Map([...builtinQuestionTypes, ...extra].map((type) => [type.name, type]));
}
