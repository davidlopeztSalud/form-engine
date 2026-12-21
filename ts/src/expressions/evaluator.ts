import type { Expression } from '../types/definition.js';

/**
 * Evaluador de expresiones de la parte de pantalla. Debe dar exactamente el
 * mismo resultado que el del servidor: ambos pasan los casos de
 * spec/expressions/expresiones.casos.json.
 *
 * Esqueleto: se construye en la fase 1 (núcleo).
 */
export function evaluate(_expression: Expression, _answers: Record<string, unknown>): boolean {
  throw new Error('Pendiente de construir: evaluate');
}
