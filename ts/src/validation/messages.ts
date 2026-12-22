/**
 * @file Catálogo de los mensajes de validación, en español. Es el mismo que el de la parte
 * de PHP: los dos se comprueban contra `spec/messages/es.json`.
 */

/** Mensajes por clave. Los marcadores `{parametro}` se sustituyen por los parámetros del error. */
export const messages = {
  required: 'Este campo es obligatorio.',
  invalid_type: 'El valor no tiene el formato esperado.',
  date: 'Indique una fecha válida (aaaa-mm-dd).',
  decimals: 'El número máximo de decimales es {decimals}.',
  max_length: 'El número máximo de caracteres es {max}.',
  min: 'Debe ser como mínimo {min}.',
  max: 'Debe ser como máximo {max}.',
  invalid_option: 'La opción elegida no es válida.',
  duplicate_option: 'No se puede elegir dos veces la misma opción.',
  min_rows: 'El número mínimo de filas es {minRows}.',
  max_rows: 'El número máximo de filas es {maxRows}.',
  max_files: 'El número máximo de archivos es {maxFiles}.',
  file_size: 'Cada archivo puede ocupar como máximo {maxMb} MB.',
  file_type: 'Este tipo de archivo no está admitido.',
} as const;

/** Clave de un mensaje del catálogo. */
export type MessageKey = keyof typeof messages;

/** Parámetros de un error: valores sencillos que también se muestran en el mensaje. */
export type ErrorParameters = Record<string, string | number | boolean | null>;

/**
 * Texto de un mensaje con sus marcadores sustituidos.
 *
 * @param key - Clave del catálogo.
 * @param parameters - Valores de los marcadores.
 * @returns El mensaje para el usuario.
 */
export function formatMessage(key: MessageKey, parameters: ErrorParameters = {}): string {
  return messages[key].replace(/\{(\w+)\}/g, (marker, name: string) => {
    if (!(name in parameters)) return marker;
    const value = parameters[name];
    return typeof value === 'boolean' ? (value ? 'sí' : 'no') : String(value);
  });
}
