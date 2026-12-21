/**
 * @file Tipos de la definición de un formulario, formato 1.
 *
 * Todas las claves y los valores fijos están en inglés. Solo los textos que
 * ve el usuario (etiquetas, ayudas y mensajes) van en español. La fuente de
 * verdad es `spec/schema/format-1.schema.json`: si cambia, se cambian estos
 * tipos.
 */

/**
 * Operadores de comparación del lenguaje de expresiones.
 * - `eq`, `neq`: igual y distinto.
 * - `in`: el valor está en una lista.
 * - `contains`: la respuesta (selección múltiple) incluye el valor.
 * - `empty`: la pregunta no tiene respuesta.
 * - `gt`, `gte`, `lt`, `lte`: mayor, mayor o igual, menor, menor o igual (números y fechas).
 */
export type ComparisonOperator = 'eq' | 'neq' | 'in' | 'contains' | 'empty' | 'gt' | 'gte' | 'lt' | 'lte';

/**
 * Referencia a la respuesta de otra pregunta, usada como valor de una comparación.
 * @example { question: 'startDate' }
 */
export interface QuestionReference {
  /** Clave de la pregunta a la que se refiere. */
  question: string;
}

/**
 * Comparación entre la respuesta de una pregunta y un valor fijo u otra respuesta.
 * Cualquier comparación con una respuesta vacía u oculta es falsa, salvo `empty`.
 */
export interface Comparison {
  /** Clave de la pregunta cuya respuesta se compara. */
  question: string;
  /** Operador de comparación. */
  op: ComparisonOperator;
  /** Valor fijo o referencia a otra respuesta; no se usa con `empty`. */
  value?: unknown;
}

/**
 * Expresión del lenguaje de condiciones: se cumplen todas, alguna, ninguna o una comparación.
 */
export type Expression = { all: Expression[] } | { any: Expression[] } | { not: Expression } | Comparison;

/** Uso de un adaptador de entrada para precargar o calcular el valor de una pregunta. */
export interface InputUse {
  /** Nombre del adaptador en el registro de piezas. */
  adapter: string;
  /** Parámetros del adaptador. */
  parameters?: Record<string, unknown>;
}

/** Propiedades comunes a todas las preguntas. */
export interface QuestionBase {
  /** Identificador estable de la pregunta entre versiones del formulario. */
  key: string;
  /** Nombre del tipo de pregunta en el registro de piezas (`short_text`, `catalog`…). */
  type: string;
  /** Texto que ve el usuario. */
  label: string;
  /** Si la respuesta es obligatoria para enviar. */
  required?: boolean;
  /** La pregunta solo se ve si se cumple esta condición. */
  visibleIf?: Expression;
  /** La pregunta solo es obligatoria si se cumple esta condición. */
  requiredIf?: Expression;
  /** Si la respuesta es un dato personal; se guarda cifrada. */
  personal?: boolean;
  /** Si la respuesta personal se puede buscar con índice ciego; exige `personal`. */
  searchable?: boolean;
  /** Adaptador que precarga o calcula el valor. */
  input?: InputUse;
  /** Parámetros propios de cada tipo de pregunta (`catalog`, `dependsOn`, `min`, `maxLength`…). */
  [parameter: string]: unknown;
}

/** Texto informativo dentro del formulario, que no es una pregunta. */
export interface InfoText {
  /** Siempre `info_text`. */
  type: 'info_text';
  /** Texto que ve el usuario. */
  text: string;
  /** El texto solo se ve si se cumple esta condición. */
  visibleIf?: Expression;
}

/** Elemento de una sección: una pregunta o un texto informativo. */
export type Element = QuestionBase | InfoText;

/** Grupo de preguntas con título. */
export interface Section {
  /** Título que ve el usuario. */
  title: string;
  /** Ayuda bajo el título. */
  help?: string;
  /** La sección solo se ve si se cumple esta condición. */
  visibleIf?: Expression;
  /** Preguntas y textos de la sección. */
  elements: Element[];
}

/** Validación entre preguntas. */
export interface Rule {
  /** La regla solo se comprueba si se cumple esta condición. */
  when?: Expression;
  /** Condición que deben cumplir las respuestas. */
  requires: Expression;
  /** Mensaje para el usuario si no se cumple. */
  message: string;
}

/** Límites de los archivos adjuntos del formulario. */
export interface AttachmentLimits {
  /** Número máximo de archivos. */
  maxFiles?: number;
  /** Tamaño máximo de cada archivo, en MB. */
  maxMb?: number;
  /** Tipos MIME admitidos. */
  types?: string[];
}

/** Uso de un adaptador de salida ante un evento. */
export interface OutputUse {
  /** Evento que lo dispara (p. ej. un paso del circuito). */
  event: string;
  /** Nombre del adaptador en el registro de piezas. */
  adapter: string;
  /** Solo se ejecuta si se cumple esta condición. */
  when?: Expression;
  /** Parámetros del adaptador. */
  parameters?: Record<string, unknown>;
}

/** Activación de un hook para este formulario. */
export interface HookUse {
  /** Punto de extensión, p. ej. `validation.after`. */
  event: string;
  /** Nombre del hook en el registro de piezas. */
  hook: string;
  /** Parámetros del hook. */
  parameters?: Record<string, unknown>;
  /** Tiempo máximo para este formulario, en milisegundos; tiene prioridad sobre los demás. */
  timeoutMs?: number;
}

/** Definición completa de una versión de formulario. */
export interface FormDefinition {
  /** Versión del formato de la definición. */
  format: 1;
  /** Secciones del formulario. */
  sections: Section[];
  /** Validaciones entre preguntas. */
  rules?: Rule[];
  /** Límites de los adjuntos, o `false` si el formulario no admite adjuntos. */
  attachments?: AttachmentLimits | false;
  /** Salidas del formulario. */
  outputs?: OutputUse[];
  /** Hooks activados para este formulario. */
  hooks?: HookUse[];
}

/**
 * Indica si un elemento es un texto informativo.
 * @param element - Elemento de una sección.
 * @returns `true` si es un texto informativo y no una pregunta.
 */
export function isInfoText(element: Element): element is InfoText {
  return element.type === 'info_text';
}
