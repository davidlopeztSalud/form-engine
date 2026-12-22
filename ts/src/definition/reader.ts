/**
 * @file Lector de la definición: el mismo criterio que `DefinitionReader` del servidor.
 */
import JSON5 from 'json5';
import type { FormDefinition } from '../types/definition.js';

/** Versiones del formato de la definición que sabe leer el motor. */
export const supportedFormats: readonly number[] = [1];

/** La definición no se puede leer. */
export class InvalidDefinitionError extends Error {
  /** @param message - Qué le falta o qué tiene mal la definición. */
  constructor(message: string) {
    super(message);
    this.name = 'InvalidDefinitionError';
  }
}

/**
 * Lee una definición escrita en JSON5 (o en JSON, que es JSON5 válido) y comprueba lo básico:
 * que sea un objeto, que su `format` sea uno de los admitidos y que tenga secciones.
 *
 * @param source - Texto de la definición.
 * @returns La definición.
 * @throws {InvalidDefinitionError} Si no se puede leer.
 */
export function readDefinition(source: string): FormDefinition {
  let data: unknown;
  try {
    data = JSON5.parse(source);
  } catch (error) {
    throw new InvalidDefinitionError(`La definición no es JSON5 válido: ${(error as Error).message}`);
  }
  if (typeof data !== 'object' || data === null || Array.isArray(data)) {
    throw new InvalidDefinitionError('La definición debe ser un objeto.');
  }
  const record = data as Record<string, unknown>;
  if (typeof record['format'] !== 'number' || !supportedFormats.includes(record['format'])) {
    throw new InvalidDefinitionError(`Formato de definición no admitido; se admiten: ${supportedFormats.join(', ')}.`);
  }
  if (!Array.isArray(record['sections']) || record['sections'].length === 0) {
    throw new InvalidDefinitionError('Falta «sections» o no es una lista con elementos.');
  }
  for (const property of ['rules', 'outputs', 'hooks']) {
    if (property in record && !Array.isArray(record[property])) {
      throw new InvalidDefinitionError(`«${property}» debe ser una lista.`);
    }
  }
  return data as FormDefinition;
}
