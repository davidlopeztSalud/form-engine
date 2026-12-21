/**
 * @file Evaluador del lenguaje de expresiones (parte de pantalla).
 *
 * Debe dar exactamente el mismo resultado que el evaluador del servidor: los
 * dos pasan los casos de `spec/expressions/expression-cases.json`.
 *
 * Reglas:
 * - Una respuesta está vacía si no existe, es `null`, es un texto vacío o es una lista vacía.
 * - Cualquier comparación con una respuesta vacía es falsa, salvo `empty`. Lo mismo si el
 *   valor es una referencia a otra pregunta vacía.
 * - `eq` y `neq` comparan sin convertir tipos (`1` no es igual a `"1"`).
 * - `gt`, `gte`, `lt` y `lte` solo comparan dos números o dos fechas `aaaa-mm-dd`; con otros
 *   tipos, o con tipos distintos, la comparación es falsa.
 */
import { defaultEngineConfig } from '../config.js';
import type { Comparison, Expression } from '../types/definition.js';

/** Límites de una expresión; por defecto, los de la configuración del motor. */
export interface ExpressionLimits {
  /** Niveles máximos de anidamiento. */
  maxDepth: number;
  /** Comparaciones máximas en toda la expresión. */
  maxComparisons: number;
}

/** La expresión supera los límites de anidamiento o de comparaciones. */
export class ExpressionLimitError extends Error {
  /**
   * @param message - Descripción del límite superado.
   */
  constructor(message: string) {
    super(message);
    this.name = 'ExpressionLimitError';
  }
}

const DEFAULT_LIMITS: ExpressionLimits = {
  maxDepth: defaultEngineConfig.maxExpressionDepth,
  maxComparisons: defaultEngineConfig.maxExpressionComparisons,
};

const ISO_DATE = /^\d{4}-\d{2}-\d{2}$/;

/**
 * Evalúa una expresión con unas respuestas.
 *
 * @param expression - Expresión que se evalúa.
 * @param answers - Respuestas actuales, indexadas por la clave de cada pregunta.
 * @param limits - Límites de la expresión; por defecto, los de la configuración.
 * @returns `true` si la expresión se cumple.
 * @throws {ExpressionLimitError} Si la expresión supera los límites.
 * @example
 * evaluate({ question: 'patients', op: 'gt', value: 0 }, { patients: 14 }); // true
 */
export function evaluate(
  expression: Expression,
  answers: Record<string, unknown>,
  limits: ExpressionLimits = DEFAULT_LIMITS,
): boolean {
  checkLimits(expression, limits);
  return evaluateNode(expression, answers);
}

/**
 * Comprueba que la expresión no supera los límites, sin evaluarla.
 *
 * @param expression - Expresión que se comprueba.
 * @param limits - Límites que se aplican.
 * @throws {ExpressionLimitError} Si los supera.
 */
export function checkLimits(expression: Expression, limits: ExpressionLimits = DEFAULT_LIMITS): void {
  const { depth, comparisons } = measure(expression);
  if (depth > limits.maxDepth) {
    throw new ExpressionLimitError(`La expresión tiene ${depth} niveles y el máximo es ${limits.maxDepth}.`);
  }
  if (comparisons > limits.maxComparisons) {
    throw new ExpressionLimitError(
      `La expresión tiene ${comparisons} comparaciones y el máximo es ${limits.maxComparisons}.`,
    );
  }
}

/**
 * Indica si una respuesta está vacía.
 *
 * @param value - Respuesta.
 * @returns `true` si no existe, es `null`, es un texto vacío o una lista vacía.
 */
export function isEmpty(value: unknown): boolean {
  return value === undefined || value === null || value === '' || (Array.isArray(value) && value.length === 0);
}

function measure(expression: Expression): { depth: number; comparisons: number } {
  const children = childrenOf(expression);
  if (children === null) {
    return { depth: 1, comparisons: 1 };
  }
  let depth = 0;
  let comparisons = 0;
  for (const child of children) {
    const m = measure(child);
    depth = Math.max(depth, m.depth);
    comparisons += m.comparisons;
  }
  return { depth: depth + 1, comparisons };
}

function childrenOf(expression: Expression): Expression[] | null {
  if ('all' in expression) return expression.all;
  if ('any' in expression) return expression.any;
  if ('not' in expression) return [expression.not];
  return null;
}

function evaluateNode(expression: Expression, answers: Record<string, unknown>): boolean {
  if ('all' in expression) return expression.all.every((e) => evaluateNode(e, answers));
  if ('any' in expression) return expression.any.some((e) => evaluateNode(e, answers));
  if ('not' in expression) return !evaluateNode(expression.not, answers);
  return compare(expression, answers);
}

function isReference(value: unknown): value is { question: string } {
  return (
    typeof value === 'object' &&
    value !== null &&
    !Array.isArray(value) &&
    Object.keys(value).length === 1 &&
    typeof (value as { question?: unknown }).question === 'string'
  );
}

function compare(comparison: Comparison, answers: Record<string, unknown>): boolean {
  const answer = answers[comparison.question];
  if (comparison.op === 'empty') {
    return isEmpty(answer);
  }
  if (isEmpty(answer)) {
    return false;
  }
  const value = isReference(comparison.value) ? answers[comparison.value.question] : comparison.value;
  if (isReference(comparison.value) && isEmpty(value)) {
    return false;
  }

  switch (comparison.op) {
    case 'eq':
      return answer === value;
    case 'neq':
      return answer !== value;
    case 'in':
      return Array.isArray(value) && value.includes(answer);
    case 'contains':
      return Array.isArray(answer) && answer.includes(value);
    case 'gt':
    case 'gte':
    case 'lt':
    case 'lte':
      return order(comparison.op, answer, value);
    default:
      return false;
  }
}

function order(op: 'gt' | 'gte' | 'lt' | 'lte', a: unknown, b: unknown): boolean {
  const bothNumbers = typeof a === 'number' && typeof b === 'number';
  const bothDates = typeof a === 'string' && typeof b === 'string' && ISO_DATE.test(a) && ISO_DATE.test(b);
  if (!bothNumbers && !bothDates) {
    return false;
  }
  const x = a as number | string;
  const y = b as number | string;
  switch (op) {
    case 'gt':
      return x > y;
    case 'gte':
      return x >= y;
    case 'lt':
      return x < y;
    case 'lte':
      return x <= y;
  }
}
