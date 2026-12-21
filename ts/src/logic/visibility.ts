/**
 * @file Cálculo de qué preguntas se ven y cuáles son obligatorias.
 */
import { evaluate, type ExpressionLimits } from '../expressions/evaluator.js';
import type { Expression, FormDefinition } from '../types/definition.js';
import { evaluationOrder, questionEntries } from './dependencyGraph.js';

/** Resultado de evaluar una definición con unas respuestas. */
export interface Evaluation {
  /** Preguntas que se ven, en el orden de la definición. */
  visible: string[];
  /** Preguntas visibles que son obligatorias, en el orden de la definición. */
  required: string[];
  /** Respuestas con las de las preguntas ocultas vaciadas. */
  effectiveAnswers: Record<string, unknown>;
}

/**
 * Decide qué preguntas se ven y cuáles son obligatorias. Una pregunta se ve si se ve su
 * sección y se cumple su `visibleIf`; es obligatoria si se ve y tiene `required: true` o se
 * cumple su `requiredIf`. Una pregunta oculta cuenta como vacía para las demás condiciones.
 *
 * @param definition - Definición del formulario.
 * @param answers - Respuestas actuales.
 * @param limits - Límites de las expresiones; por defecto, los de la configuración.
 * @returns Preguntas visibles y obligatorias.
 * @throws {DependencyCycleError} Si hay dependencias en círculo.
 */
export function evaluateForm(
  definition: FormDefinition,
  answers: Record<string, unknown>,
  limits?: ExpressionLimits,
): Evaluation {
  const entries = questionEntries(definition);
  const effective: Record<string, unknown> = { ...answers };
  const visible = new Set<string>();
  const required = new Set<string>();
  const holds = (expression: Expression | undefined, whenAbsent: boolean): boolean =>
    expression === undefined ? whenAbsent : evaluate(expression, effective, limits);

  for (const key of evaluationOrder(definition)) {
    const { question, sectionVisibleIf } = entries.get(key)!;
    if (!(holds(sectionVisibleIf, true) && holds(question.visibleIf, true))) {
      effective[key] = null;
      continue;
    }
    visible.add(key);
    if (question.required === true || holds(question.requiredIf, false)) required.add(key);
  }

  const inOrder = (set: Set<string>): string[] => [...entries.keys()].filter((k) => set.has(k));
  return { visible: inOrder(visible), required: inOrder(required), effectiveAnswers: effective };
}
