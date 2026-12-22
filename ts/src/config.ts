/**
 * @file Configuración del motor.
 */

/** Configuración del motor. Ningún límite está fijado en el código: todos son parámetros. */
export interface EngineConfig {
  /** Tiempo máximo de un hook que no tiene uno propio, en milisegundos. */
  hookTimeoutMs: number;
  /** Tope que ningún hook puede superar, en milisegundos. */
  hookTimeoutMaxMs: number;
  /** Profundidad máxima de eventos anidados. */
  maxEventDepth: number;
  /** Niveles máximos de anidamiento de una expresión. */
  maxExpressionDepth: number;
  /** Comparaciones máximas por expresión. */
  maxExpressionComparisons: number;
  /** Adjuntos por defecto, si el formulario no dice otra cosa. */
  attachments: {
    /** Número máximo de archivos. */
    maxFiles: number;
    /** Tamaño máximo de cada archivo, en MB. */
    maxMb: number;
    /** Tipos MIME admitidos. */
    types: readonly string[];
  };
}

/**
 * Valores por defecto de la configuración, iguales a los del servidor (`EngineConfig`).
 * La aplicación los puede cambiar.
 */
export const defaultEngineConfig: Readonly<EngineConfig> = {
  hookTimeoutMs: 2000,
  hookTimeoutMaxMs: 30000,
  maxEventDepth: 3,
  maxExpressionDepth: 10,
  maxExpressionComparisons: 50,
  attachments: {
    maxFiles: 5,
    maxMb: 10,
    types: ['application/pdf', 'image/jpeg', 'image/png', 'image/bmp', 'image/gif', 'image/tiff', 'image/webp'],
  },
};
