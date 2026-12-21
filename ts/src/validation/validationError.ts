/** Códigos de error iniciales; cada pieza puede añadir los suyos. */
export const ErrorCode = {
  Required: 'OBLIGATORIA',
  InvalidType: 'TIPO_NO_VALIDO',
  OutOfRange: 'FUERA_DE_RANGO',
  Length: 'LONGITUD',
  InvalidOption: 'OPCION_NO_VALIDA',
  Rule: 'REGLA',
  Veto: 'VETO',
  InvalidAttachment: 'ADJUNTO_NO_VALIDO',
  InvalidDefinition: 'DEFINICION_NO_VALIDA',
  Conflict: 'CONFLICTO',
} as const;

/**
 * Error común del motor, con la misma forma que en el servidor y en la API.
 */
export interface ValidationError {
  codigo: string;
  /** Pregunta a la que se refiere, p. ej. "prestaciones[2].pacientes"; vacío si es general. */
  ruta: string;
  /** Mensaje para el usuario, en español. */
  mensaje: string;
  parametros: Record<string, string | number | boolean | null>;
}
