/**
 * @file Desplegables de catálogo en la pantalla: los casos `dependents` y `options` de
 * `spec/options`. Las opciones en sí y su comprobación al enviar son del servidor.
 */
import { readFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import JSON5 from 'json5';
import { canLoadOptions, catalogDependents } from '../src/logic/catalog.js';
import type { FormDefinition } from '../src/types/definition.js';

interface OptionsSpec {
  definitionFile: string;
  options: { name: string; question: string; answers: Record<string, unknown>; adapterCalls?: number }[];
  dependents: { name: string; changed: string; expected: string[] }[];
}

const specDir = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec');
const read = (...parts: string[]): unknown => JSON5.parse(readFileSync(join(specDir, ...parts), 'utf8'));
const suites = readdirSync(join(specDir, 'options'))
  .filter((file) => file.endsWith('.json5'))
  .sort()
  .map((file) => {
    const suite = read('options', file) as OptionsSpec;
    return { file, suite, definition: read('definitions', suite.definitionFile) as FormDefinition };
  });

describe.each(suites)('desplegables de catálogo: $file', ({ suite, definition }) => {
  it.each(suite.dependents.map((c) => [c.name, c] as const))('%s', (_name, testCase) => {
    expect(catalogDependents(definition, testCase.changed)).toEqual(testCase.expected);
  });

  it.each(suite.options.map((c) => [c.name, c] as const))('se pueden pedir las opciones si el servidor las consultaría: %s', (_name, testCase) => {
    expect(canLoadOptions(definition, testCase.question, testCase.answers)).toBe(testCase.adapterCalls !== 0);
  });

  it('no se piden opciones de una pregunta que no es de catálogo', () => {
    expect(canLoadOptions(definition, 'quantity', {})).toBe(false);
  });
});
