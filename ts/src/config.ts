/**
 * Valores por defecto de la configuración del motor, iguales a los del
 * servidor (EngineConfig). Ningún límite está fijado en el código: la
 * aplicación los puede cambiar.
 */
export const defaultEngineConfig = {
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
} as const;
