/**
 * @file Grafo de dependencias entre las preguntas de una definición.
 */
import type { Expression, FormDefinition, QuestionBase } from '../types/definition.js';
import { isInfoText } from '../types/definition.js';

/** Las preguntas dependen unas de otras en círculo; la definición no se puede publicar. */
export class DependencyCycleError extends Error {
  /**
   * @param keys - Preguntas implicadas.
   */
  constructor(public readonly keys: string[]) {
    super(`Dependencias en círculo entre las preguntas: ${keys.join(', ')}.`);
    this.name = 'DependencyCycleError';
  }
}

/**
 * Claves de las preguntas que cita una expresión, también las que se usan como valor.
 *
 * @param expression - Expresión, o `undefined`.
 * @returns Claves citadas.
 */
export function references(expression: Expression | undefined): string[] {
  if (expression === undefined) return [];
  if ('all' in expression) return expression.all.flatMap(references);
  if ('any' in expression) return expression.any.flatMap(references);
  if ('not' in expression) return references(expression.not);
  const refs = [expression.question];
  const value = expression.value;
  if (typeof value === 'object' && value !== null && !Array.isArray(value)) {
    const ref = (value as { question?: unknown }).question;
    if (typeof ref === 'string' && Object.keys(value).length === 1) refs.push(ref);
  }
  return refs;
}

/** Pregunta de primer nivel con la condición de visibilidad de su sección. */
export interface QuestionEntry {
  question: QuestionBase;
  sectionVisibleIf: Expression | undefined;
}

/**
 * Preguntas de primer nivel de una definición, en orden, sin textos informativos.
 *
 * @param definition - Definición del formulario.
 * @returns Preguntas indexadas por su clave.
 */
export function questionEntries(definition: FormDefinition): Map<string, QuestionEntry> {
  const entries = new Map<string, QuestionEntry>();
  for (const section of definition.sections) {
    for (const element of section.elements) {
      if (!isInfoText(element)) {
        entries.set(element.key, { question: element, sectionVisibleIf: section.visibleIf });
      }
    }
  }
  return entries;
}

/**
 * Orden en que hay que evaluar las preguntas: cada una después de las que depende y, a
 * igualdad, en el orden de la definición. Las referencias a preguntas inexistentes se ignoran.
 *
 * @param definition - Definición del formulario.
 * @returns Claves en orden de evaluación.
 * @throws {DependencyCycleError} Si hay dependencias en círculo.
 */
export function evaluationOrder(definition: FormDefinition): string[] {
  const entries = questionEntries(definition);
  const keys = [...entries.keys()];
  const pending = new Map<string, string[]>();
  for (const [key, { question, sectionVisibleIf }] of entries) {
    const dependsOn = Array.isArray(question.dependsOn)
      ? (question.dependsOn as unknown[]).filter((k): k is string => typeof k === 'string')
      : [];
    const refs = [
      ...references(sectionVisibleIf),
      ...references(question.visibleIf),
      ...references(question.requiredIf),
      ...dependsOn,
    ];
    pending.set(key, [...new Set(refs)].filter((k) => k !== key && keys.includes(k)));
  }

  const order: string[] = [];
  while (pending.size > 0) {
    const ready = [...pending.entries()].find(([, deps]) => deps.every((d) => order.includes(d)));
    if (ready === undefined) throw new DependencyCycleError([...pending.keys()]);
    order.push(ready[0]);
    pending.delete(ready[0]);
  }
  return order;
}
