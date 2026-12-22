/**
 * @file Ejemplo 4. Desplegables dependientes en la pantalla (centro → departamento → artículo).
 * La pantalla no llama a adaptadores: pide las opciones a la API de la aplicación, que llama a
 * `options()` en el servidor (ver el ejemplo de PHP). Aquí la API se simula con una función.
 * `canLoadOptions` dice cuándo se pueden pedir, y `catalogDependents`, qué hay que volver a pedir
 * cuando cambia una respuesta.
 */
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { canLoadOptions, catalogDependents, readDefinition, type CatalogOption } from '../../ts/src/index.js';

/** Simula la API de la aplicación: en la realidad sería una petición al servidor. */
const api: Record<string, (answers: Record<string, unknown>) => CatalogOption[]> = {
  center: () => [{ value: 1, label: 'Centro norte' }, { value: 2, label: 'Centro sur' }],
  department: (answers) =>
    answers['center'] === 1 ? [{ value: 4, label: 'Compras' }, { value: 5, label: 'Almacén' }] : [{ value: 6, label: 'Mantenimiento' }],
  item: (answers) => (answers['department'] === 4 ? [{ value: 'P-200', label: 'Proyector' }] : []),
};

/**
 * Ejecuta el ejemplo.
 *
 * @returns Las líneas que escribe el ejemplo.
 */
export function run(): string[] {
  const out: string[] = [];
  const file = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec', 'definitions', 'material-request.json5');
  const definition = readDefinition(readFileSync(file, 'utf8'));
  const answers: Record<string, unknown> = {};

  const load = (key: string): void => {
    if (!canLoadOptions(definition, key, answers)) {
      out.push(`${key}: todavía no (falta una respuesta de la que depende)`);
      return;
    }
    out.push(`${key}: ${api[key]!(answers).map((option) => option.label).join(', ')}`);
  };

  load('item');
  answers['center'] = 1;
  load('department');
  answers['department'] = 4;
  load('item');
  answers['item'] = 'P-200';

  // El usuario cambia el centro: hay que volver a pedir (y vaciar) lo que depende de él.
  answers['center'] = 2;
  const stale = catalogDependents(definition, 'center');
  out.push(`Al cambiar el centro hay que volver a pedir: ${stale.join(', ')}`);
  for (const key of stale) delete answers[key];
  load('department');
  return out;
}
