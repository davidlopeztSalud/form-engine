/**
 * @file Validación de las respuestas de un envío, igual que en el servidor.
 */
import { defaultEngineConfig, type EngineConfig } from '../config.js';
import { evaluate } from '../expressions/evaluator.js';
import { references, questionEntries } from '../logic/dependencyGraph.js';
import { evaluateForm } from '../logic/visibility.js';
import { questionTypeRegistry } from '../questionTypes/builtins.js';
import { ValidationContext, type QuestionTypeRegistry } from '../questionTypes/questionType.js';
import type { FormDefinition } from '../types/definition.js';
import { ErrorCode, type ValidationError } from './validationError.js';

/** Opciones de la validación. */
export interface ValidateOptions {
  /** `true` al enviar (por defecto); `false` al guardar un borrador. */
  submitting?: boolean;
  /** Configuración; por defecto, la del motor. */
  config?: EngineConfig;
  /** Tipos de pregunta; por defecto, los que trae el motor. */
  types?: QuestionTypeRegistry;
}

/**
 * Valida las respuestas con la definición. Las preguntas ocultas no se validan y cuentan como
 * vacías. Al enviar: tipos, obligatorias y reglas entre preguntas (cada regla incumplida da un
 * error `RULE` en la primera pregunta que cita su `requires`). Al guardar un borrador: solo
 * los tipos de lo que hay.
 *
 * @param definition - Definición del formulario.
 * @param answers - Respuestas.
 * @param options - Si se envía, configuración y tipos de pregunta.
 * @returns Errores en el orden de la definición y después los de las reglas.
 */
export function validateForm(
  definition: FormDefinition,
  answers: Record<string, unknown>,
  options: ValidateOptions = {},
): ValidationError[] {
  const config = options.config ?? defaultEngineConfig;
  const submitting = options.submitting ?? true;
  const limits = { maxDepth: config.maxExpressionDepth, maxComparisons: config.maxExpressionComparisons };
  const evaluation = evaluateForm(definition, answers, limits);
  const visible = new Set(evaluation.visible);
  const required = new Set(evaluation.required);
  const context = new ValidationContext(config, options.types ?? questionTypeRegistry(), submitting);

  const errors: ValidationError[] = [];
  for (const [key, { question }] of questionEntries(definition)) {
    if (!visible.has(key)) continue;
    errors.push(...context.validateValue(answers[key], question, key, required.has(key)));
  }
  if (!submitting) return errors;

  (definition.rules ?? []).forEach((rule, index) => {
    const effective = evaluation.effectiveAnswers;
    const applies = rule.when === undefined || evaluate(rule.when, effective, limits);
    if (applies && !evaluate(rule.requires, effective, limits)) {
      errors.push({ code: ErrorCode.Rule, path: references(rule.requires)[0] ?? '', message: rule.message, parameters: { rule: index } });
    }
  });
  return errors;
}
