/**
 * @file Punto de entrada del paquete `@hugf/form-engine`.
 */
export * from './types/definition.js';
export * from './validation/validationError.js';
export { evaluate, checkLimits, isEmpty, ExpressionLimitError } from './expressions/evaluator.js';
export type { ExpressionLimits } from './expressions/evaluator.js';
export { defaultEngineConfig } from './config.js';
export { evaluationOrder, references, DependencyCycleError } from './logic/dependencyGraph.js';
export { evaluateForm } from './logic/visibility.js';
export type { Evaluation } from './logic/visibility.js';
