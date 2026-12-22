/**
 * @file Conformidad de la validación con los casos de `spec/validation` y del catálogo de
 * mensajes con `spec/messages/es.json`. El servidor (PHP) pasa los mismos casos.
 */
import { readFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import JSON5 from 'json5';
import { messages, formatMessage } from '../src/validation/messages.js';
import { validateForm } from '../src/validation/validator.js';
import { decimalsOf } from '../src/questionTypes/builtins.js';
import type { FormDefinition } from '../src/types/definition.js';
import type { ValidationError } from '../src/validation/validationError.js';

/** Un caso de validación. */
interface ValidationCase {
  name: string;
  answers: Record<string, unknown>;
  errors: ValidationError[];
  submitting?: boolean;
  withoutBase?: boolean;
}

const specDir = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec');
const read = (...parts: string[]): unknown => JSON5.parse(readFileSync(join(specDir, ...parts), 'utf8'));

const suites = readdirSync(join(specDir, 'validation'))
  .filter((file) => file.endsWith('.json5'))
  .sort()
  .map((file) => {
    const suite = read('validation', file) as { definitionFile: string; base?: Record<string, unknown>; cases: ValidationCase[] };
    return { file, definition: read('definitions', suite.definitionFile) as FormDefinition, base: suite.base ?? {}, cases: suite.cases };
  });

describe('hay casos de validación para cada definición con lógica', () => {
  it('al menos tres ficheros de casos', () => {
    expect(suites.length).toBeGreaterThanOrEqual(3);
  });
});

describe.each(suites)('validación: $file', ({ definition, base, cases }) => {
  it.each(cases.map((c) => [c.name, c] as const))('%s', (_name, testCase) => {
    const answers = testCase.withoutBase === true ? testCase.answers : { ...base, ...testCase.answers };
    expect(validateForm(definition, answers, { submitting: testCase.submitting ?? true })).toEqual(testCase.errors);
  });
});

describe('catálogo de mensajes', () => {
  it('es igual que spec/messages/es.json', () => {
    expect({ ...messages }).toEqual(read('messages', 'es.json'));
  });

  it('sustituye los marcadores por los parámetros', () => {
    expect(formatMessage('max_length', { max: 20 })).toBe('El número máximo de caracteres es 20.');
  });
});

describe('decimales', () => {
  it('se cuentan como en el servidor, con la representación más corta', () => {
    expect([decimalsOf(1.0), decimalsOf(0.1), decimalsOf(12.345), decimalsOf(1e-7), decimalsOf(1e21)]).toEqual([0, 1, 3, 7, 0]);
  });
});
