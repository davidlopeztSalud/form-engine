/**
 * Tipos de la definición de un formulario, formato 1.
 *
 * Los nombres de los tipos son del código (en inglés); las claves son las del
 * JSON guardado en la base de datos de la aplicación (en español). La fuente
 * de verdad es spec/schema/formato-1.schema.json: si cambia, se cambian estos
 * tipos (más adelante se generarán automáticamente a partir del esquema).
 */

export type ComparisonOperator =
  | 'igual' | 'distinto' | 'en' | 'contiene' | 'vacio'
  | 'mayor' | 'mayor_igual' | 'menor' | 'menor_igual';

/** Valor fijo o referencia a otra respuesta. */
export type ExpressionValue = unknown | { pregunta: string };

export type Expression =
  | { todas: Expression[] }
  | { alguna: Expression[] }
  | { no: Expression }
  | { pregunta: string; op: ComparisonOperator; valor?: ExpressionValue };

export interface PieceUse {
  adaptador: string;
  parametros?: Record<string, unknown>;
}

export interface QuestionBase {
  clave: string;
  tipo: string;
  etiqueta: string;
  obligatoria?: boolean;
  visible_si?: Expression;
  obligatoria_si?: Expression;
  personal?: boolean;
  buscable?: boolean;
  entrada?: PieceUse;
  /** Parámetros propios de cada tipo de pregunta (catalogo, depende_de, min, max…). */
  [parametro: string]: unknown;
}

export interface InfoText {
  tipo: 'texto_informativo';
  texto: string;
  visible_si?: Expression;
}

export type Element = QuestionBase | InfoText;

export interface Section {
  titulo: string;
  ayuda?: string;
  visible_si?: Expression;
  elementos: Element[];
}

export interface Rule {
  si?: Expression;
  exige: Expression;
  mensaje: string;
}

export interface AttachmentLimits {
  max_archivos?: number;
  max_mb?: number;
  tipos?: string[];
}

export interface OutputUse {
  evento: string;
  adaptador: string;
  si?: Expression;
  parametros?: Record<string, unknown>;
}

export interface HookUse {
  evento: string;
  hook: string;
  parametros?: Record<string, unknown>;
  tiempo_max_ms?: number;
}

export interface FormDefinition {
  formato: 1;
  secciones: Section[];
  reglas?: Rule[];
  adjuntos?: AttachmentLimits | false;
  salidas?: OutputUse[];
  hooks?: HookUse[];
}

export function isInfoText(element: Element): element is InfoText {
  return element.tipo === 'texto_informativo';
}
