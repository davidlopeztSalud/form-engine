/**
 * @file Modelo de errores común del motor, con la misma forma en el servidor y en la API.
 */

/** Códigos de error iniciales. Cada pieza puede añadir los suyos. */
export const ErrorCode = {
  Required: 'REQUIRED',
  InvalidType: 'INVALID_TYPE',
  OutOfRange: 'OUT_OF_RANGE',
  Length: 'LENGTH',
  InvalidOption: 'INVALID_OPTION',
  Rule: 'RULE',
  Veto: 'VETO',
  InvalidAttachment: 'INVALID_ATTACHMENT',
  InvalidDefinition: 'INVALID_DEFINITION',
  Conflict: 'CONFLICT',
} as const;

/** Error de validación del motor. */
export interface ValidationError {
  /** Código fijo en mayúsculas (ver {@link ErrorCode}). */
  code: string;
  /** Pregunta a la que se refiere, p. ej. `prestaciones[2].patients`; vacío si es general. */
  path: string;
  /** Mensaje para el usuario, en español. */
  message: string;
  /** Datos del error, p. ej. el mínimo permitido. */
  parameters: Record<string, string | number | boolean | null>;
}
