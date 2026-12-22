/**
 * @file Catálogo de los mensajes de validación, en español. Es el mismo que el de la parte
 * de PHP: los dos se comprueban contra `spec/messages/es.json`.
 */

/**
 * Mensajes por clave. Los marcadores `{parametro}` se sustituyen por los parámetros del error.
 * Incluye los de la comprobación al publicar, que hace el servidor.
 */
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
  definition_unreadable: 'No se puede leer la definición: {reason}',
  schema_required: 'Falta «{property}».',
  schema_property: 'La propiedad «{property}» no está admitida.',
  schema_type: 'El valor debe ser de tipo {type}.',
  schema_value: 'El valor no es ninguno de los admitidos.',
  schema_pattern: 'El valor no tiene el formato admitido.',
  schema_min_items: 'El número mínimo de elementos es {min}.',
  schema_min_length: 'El número mínimo de caracteres es {min}.',
  schema_minimum: 'El valor mínimo es {min}.',
  schema_other: 'El valor no cumple el esquema del formato (regla «{keyword}»).',
  duplicate_key: 'La clave «{key}» está repetida.',
  unknown_type: 'El tipo de pregunta «{type}» no está registrado.',
  unknown_question: 'La pregunta «{question}» no existe.',
  incompatible_operator: 'El operador «{op}» no se puede usar con una pregunta de tipo «{type}».',
  expression_too_complex: 'La condición supera el máximo de {maxDepth} niveles o de {maxComparisons} comparaciones.',
  duplicate_option_value: 'El valor «{value}» está repetido en las opciones.',
  unknown_adapter: 'El adaptador «{adapter}» no está registrado.',
  unknown_hook: 'El hook «{hook}» no está registrado.',
  unsupported_in_column: 'Las columnas de una tabla no admiten «{property}».',
  dependency_cycle: 'Hay dependencias en círculo entre las preguntas: {questions}.',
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
