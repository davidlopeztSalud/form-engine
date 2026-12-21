/**
 * @file Evaluador de expresiones de la parte de pantalla.
 */
import type { Expression } from '../types/definition.js';

/**
 * Evalúa una expresión con unas respuestas. Debe dar exactamente el mismo
 * resultado que el evaluador del servidor: los dos pasan los casos de
 * `spec/expressions/expression-cases.json`.
 *
 * @param _expression - Expresión que se evalúa.
 * @param _answers - Respuestas actuales, indexadas por la clave de cada pregunta.
 * @returns `true` si la expresión se cumple.
 * @throws {Error} Siempre, mientras no se construya (fase 1).
 */
export function evaluate(_expression: Expression, _answers: Record<string, unknown>): boolean {
  throw new Error('Pendiente de construir: evaluate');
}
