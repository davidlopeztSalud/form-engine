/**
 * @file Configuración por defecto del motor.
 */

/**
 * Valores por defecto de la configuración, iguales a los del servidor
 * (`EngineConfig`). Ningún límite está fijado en el código: la aplicación
 * los puede cambiar.
 */
export const defaultEngineConfig = {
  /** Tiempo máximo de un hook que no tiene uno propio, en milisegundos. */
  hookTimeoutMs: 2000,
  /** Tope que ningún hook puede superar, en milisegundos. */
  hookTimeoutMaxMs: 30000,
  /** Profundidad máxima de eventos anidados. */
  maxEventDepth: 3,
  /** Niveles máximos de anidamiento de una expresión. */
  maxExpressionDepth: 10,
  /** Comparaciones máximas por expresión. */
  maxExpressionComparisons: 50,
  /** Adjuntos por defecto, si el formulario no dice otra cosa. */
  attachments: {
    maxFiles: 5,
    maxMb: 10,
    types: ['application/pdf', 'image/jpeg', 'image/png', 'image/bmp', 'image/gif', 'image/tiff', 'image/webp'],
  },
} as const;
