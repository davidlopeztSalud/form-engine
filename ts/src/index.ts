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
export type { EngineConfig } from './config.js';
export { messages, formatMessage } from './validation/messages.js';
export type { MessageKey, ErrorParameters } from './validation/messages.js';
export { validateForm } from './validation/validator.js';
export type { ValidateOptions } from './validation/validator.js';
export { ValidationContext, BaseQuestionType, isPlainObject, isNumber } from './questionTypes/questionType.js';
export type { QuestionType, QuestionTypeRegistry, ExportColumn, ErrorCodeValue } from './questionTypes/questionType.js';
export {
  builtinQuestionTypes,
  questionTypeRegistry,
  decimalsOf,
  TextType,
  NumberType,
  DateType,
  YesNoType,
  ChoiceType,
  CatalogType,
  TableType,
  FileType,
} from './questionTypes/builtins.js';
export type { FileAnswer } from './questionTypes/builtins.js';
export { readDefinition, supportedFormats, InvalidDefinitionError } from './definition/reader.js';
export { catalogDependents, canLoadOptions } from './logic/catalog.js';
export type { CatalogOption } from './logic/catalog.js';
