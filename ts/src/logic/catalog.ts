/**
 * @file Utilidades de pantalla para los desplegables de catálogo. La pantalla no llama a
 * adaptadores: pide las opciones a la API de la aplicación, que llama a `options()` en el
 * servidor. Estas funciones le dicen cuándo puede pedirlas y cuándo tiene que volver a hacerlo.
 */
import { isEmpty } from '../expressions/evaluator.js';
import type { FormDefinition } from '../types/definition.js';
import { questionEntries } from './dependencyGraph.js';
import { evaluateForm } from './visibility.js';

/** Una opción de un catálogo, tal como la devuelve el servidor. */
export interface CatalogOption {
  /** Identificador de la opción: lo que se guarda como respuesta. */
  value: string | number;
  /** Texto que ve el usuario. */
  label: string;
}

/**
 * Preguntas cuyo `dependsOn` incluye, directa o indirectamente, la pregunta que ha cambiado.
 * Sus opciones hay que volver a pedirlas (y su respuesta puede haber dejado de ser válida).
 *
 * @param definition - Definición del formulario.
 * @param changedKey - Pregunta cuya respuesta ha cambiado.
 * @returns Claves de las preguntas afectadas, en el orden de la definición.
 */
export function catalogDependents(definition: FormDefinition, changedKey: string): string[] {
  const entries = questionEntries(definition);
  const dependsOn = (key: string): string[] => (entries.get(key)?.question['dependsOn'] as string[] | undefined) ?? [];
  const affected = new Set<string>();
  let frontier = [changedKey];
  while (frontier.length > 0) {
    const next: string[] = [];
    for (const key of entries.keys()) {
      if (!affected.has(key) && dependsOn(key).some((dependency) => frontier.includes(dependency))) {
        affected.add(key);
        next.push(key);
      }
    }
    frontier = next;
  }
  return [...entries.keys()].filter((key) => affected.has(key));
}

/**
 * Si ya se pueden pedir las opciones de una pregunta de catálogo: se ve y tiene respuesta en
 * todas las preguntas de las que depende. Si no, el servidor devolvería una lista vacía.
 *
 * @param definition - Definición del formulario.
 * @param key - Clave de la pregunta de catálogo.
 * @param answers - Respuestas actuales.
 * @returns `true` si se pueden pedir.
 */
export function canLoadOptions(definition: FormDefinition, key: string, answers: Record<string, unknown>): boolean {
  const question = questionEntries(definition).get(key)?.question;
  if (question === undefined || question.type !== 'catalog') return false;
  const evaluation = evaluateForm(definition, answers);
  if (!evaluation.visible.includes(key)) return false;
  return ((question['dependsOn'] as string[] | undefined) ?? []).every(
    (dependency) => !isEmpty(evaluation.effectiveAnswers[dependency]),
  );
}
