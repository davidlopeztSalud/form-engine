/**
 * @file Interfaz de los tipos de pregunta y contexto de validación.
 */
import type { EngineConfig } from '../config.js';
import { isEmpty } from '../expressions/evaluator.js';
import type { QuestionBase } from '../types/definition.js';
import { ErrorCode, type ValidationError } from '../validation/validationError.js';
import { formatMessage, type ErrorParameters, type MessageKey } from '../validation/messages.js';

/** Código de error del motor. */
export type ErrorCodeValue = (typeof ErrorCode)[keyof typeof ErrorCode];

/** Columna con la que una pregunta sale en las exportaciones. */
export interface ExportColumn {
  /** Clave de la columna. */
  key: string;
  /** Título de la columna. */
  label: string;
}

/**
 * Tipo de pregunta: cómo se valida, se normaliza, sale en las exportaciones y en las
 * estadísticas. Es la misma pieza que en el servidor, con el mismo nombre y versión.
 */
export interface QuestionType {
  /** Nombre con el que la definición se refiere al tipo, p. ej. `number`. */
  readonly name: string;
  /** Versión mayor del tipo. */
  readonly version: number;
  /**
   * Comprueba un valor que no está vacío.
   *
   * @param value - Respuesta.
   * @param question - Pregunta tal como está en la definición.
   * @param path - Ruta de la pregunta, p. ej. `items[2].quantity`.
   * @param context - Configuración, otros tipos y si se está enviando.
   * @returns Errores encontrados; vacío si el valor es correcto.
   */
  validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[];
  /**
   * Deja el valor en su forma canónica antes de guardarlo.
   *
   * @param value - Respuesta.
   * @param question - Pregunta.
   * @returns Valor normalizado.
   */
  normalize(value: unknown, question: QuestionBase): unknown;
  /**
   * Columnas con las que la pregunta sale en las exportaciones.
   *
   * @param question - Pregunta.
   * @returns Columnas.
   */
  exportColumns(question: QuestionBase): ExportColumn[];
  /**
   * Si la pregunta admite gráfico automático en las estadísticas.
   *
   * @param question - Pregunta.
   * @returns `true` si lo admite.
   */
  hasStatistics(question: QuestionBase): boolean;
}

/** Tipos de pregunta disponibles, por nombre. */
export type QuestionTypeRegistry = ReadonlyMap<string, QuestionType>;

/** Lo que necesita un tipo de pregunta para validar. */
export class ValidationContext {
  /**
   * @param config - Configuración del motor (límites por defecto).
   * @param types - Tipos de pregunta registrados, para validar las columnas de una tabla.
   * @param submitting - `true` al enviar; `false` al guardar un borrador.
   */
  constructor(
    readonly config: EngineConfig,
    readonly types: QuestionTypeRegistry,
    readonly submitting: boolean,
  ) {}

  /**
   * Tipo de pregunta registrado con ese nombre.
   *
   * @param name - Nombre del tipo.
   * @returns El tipo.
   * @throws {Error} Si no está registrado.
   */
  type(name: string): QuestionType {
    const type = this.types.get(name);
    if (type === undefined) throw new Error(`El tipo de pregunta «${name}» no está registrado.`);
    return type;
  }

  /**
   * Crea un error con su mensaje del catálogo.
   *
   * @param code - Código del error.
   * @param path - Ruta de la pregunta.
   * @param messageKey - Clave del catálogo de mensajes.
   * @param parameters - Parámetros del error.
   * @returns El error.
   */
  error(code: ErrorCodeValue, path: string, messageKey: MessageKey, parameters: ErrorParameters = {}): ValidationError {
    return { code, path, message: formatMessage(messageKey, parameters), parameters };
  }

  /**
   * Valida un valor con el tipo de su pregunta: si está vacío, solo comprueba que no sea
   * obligatorio al enviar; si no, aplica las comprobaciones del tipo.
   *
   * @param value - Respuesta.
   * @param question - Pregunta.
   * @param path - Ruta de la pregunta.
   * @param required - Si la pregunta es obligatoria.
   * @returns Errores encontrados.
   */
  validateValue(value: unknown, question: QuestionBase, path: string, required: boolean): ValidationError[] {
    if (isEmpty(value)) {
      return required && this.submitting ? [this.error(ErrorCode.Required, path, 'required')] : [];
    }
    return this.type(question.type).validate(value, question, path, this);
  }
}

/** Base de los tipos incluidos: versión 1, sin normalización, una columna y sin estadísticas. */
export abstract class BaseQuestionType implements QuestionType {
  abstract readonly name: string;
  readonly version: number = 1;

  abstract validate(value: unknown, question: QuestionBase, path: string, context: ValidationContext): ValidationError[];

  normalize(value: unknown, _question: QuestionBase): unknown {
    return value;
  }

  exportColumns(question: QuestionBase): ExportColumn[] {
    return [{ key: question.key, label: question.label }];
  }

  hasStatistics(_question: QuestionBase): boolean {
    return false;
  }
}

/**
 * Si un valor es un objeto normal (no una lista ni `null`).
 *
 * @param value - Valor.
 * @returns `true` si es un objeto.
 */
export function isPlainObject(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

/**
 * Si un valor es un número entero o decimal (finito).
 *
 * @param value - Valor.
 * @returns `true` si es un número.
 */
export function isNumber(value: unknown): value is number {
  return typeof value === 'number' && Number.isFinite(value);
}
