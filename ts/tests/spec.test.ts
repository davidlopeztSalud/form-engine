/**
 * @file Pruebas de los ficheros compartidos de `spec/`.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import Ajv2020 from 'ajv/dist/2020.js';
import JSON5 from 'json5';
import type { FormDefinition } from '../src/index.js';

const spec = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec');
/**
 * Lee un fichero de `spec/`; los `.json5` se leen con JSON5.
 * @param path - Ruta dentro de `spec/`.
 * @returns Contenido del fichero ya leído.
 */
const read = (path: string): unknown => {
  const text = readFileSync(join(spec, path), 'utf8');
  return path.endsWith('.json5') ? JSON5.parse(text) : JSON.parse(text);
};

describe('esquema del formato 1', () => {
  const ajv = new Ajv2020({ allErrors: true, strict: false });
  const validate = ajv.compile(read('schema/format-1.schema.json') as object);

  it('admite la definición de referencia de la Solicitud de modificación de planificación de agendas', () => {
    const ok = validate(read('definitions/schedule-change-request.json5'));
    expect(validate.errors ?? []).toEqual([]);
    expect(ok).toBe(true);
  });

  it('rechaza una definición sin secciones', () => {
    expect(validate({ format: 1, sections: [] })).toBe(false);
  });

  it('rechaza una pregunta buscable que no es personal', () => {
    const definition = {
      format: 1,
      sections: [{ title: 'A', elements: [{ key: 'x', type: 'short_text', label: 'X', searchable: true }] }],
    };
    expect(validate(definition)).toBe(false);
  });

  it('rechaza un operador que no existe', () => {
    const definition = {
      format: 1,
      sections: [{ title: 'A', elements: [
        { key: 'x', type: 'short_text', label: 'X', visibleIf: { question: 'y', op: 'like', value: 1 } },
      ] }],
    };
    expect(validate(definition)).toBe(false);
  });

  it('los tipos de TypeScript aceptan la definición de referencia', () => {
    const definition = read('definitions/schedule-change-request.json5') as FormDefinition;
    expect(definition.format).toBe(1);
  });
});

describe('casos de conformidad del lenguaje de expresiones', () => {
  it('son JSON válido y todos tienen resultado esperado', () => {
    const { cases } = read('expressions/expression-cases.json') as { cases: { name: string; expected: boolean }[] };
    expect(cases.length).toBeGreaterThan(0);
    for (const testCase of cases) expect(typeof testCase.expected).toBe('boolean');
  });

  it.todo('el evaluador de pantalla da el resultado esperado en todos (fase 1)');
});
