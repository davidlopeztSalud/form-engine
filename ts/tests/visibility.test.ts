/**
 * @file Pruebas de visibilidad y obligatoriedad: conformidad con los casos comunes y grafo.
 */
import { readFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import JSON5 from 'json5';
import { evaluateForm, evaluationOrder, DependencyCycleError, type FormDefinition } from '../src/index.js';

interface VisibilityCase {
  name: string;
  answers: Record<string, unknown>;
  visible: string[];
  required: string[];
}

/** Fichero de casos: trae su definición o el nombre de una de `spec/definitions`. */
interface VisibilitySpec {
  definition?: FormDefinition;
  definitionFile?: string;
  cases: VisibilityCase[];
}

const specDir = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec');
/**
 * Lee un fichero JSON5 de `spec/`.
 * @param parts - Ruta dentro de `spec/`.
 * @returns Contenido ya leído.
 */
const readJson5 = (...parts: string[]): unknown => JSON5.parse(readFileSync(join(specDir, ...parts), 'utf8'));
const spec = readJson5('visibility', 'visibility-cases.json5') as VisibilitySpec & { definition: FormDefinition };

const suites = readdirSync(join(specDir, 'visibility')).filter((f) => f.endsWith('.json5')).sort().map((file) => {
  const suite = readJson5('visibility', file) as VisibilitySpec;
  const definition = suite.definitionFile
    ? (readJson5('definitions', suite.definitionFile) as FormDefinition)
    : (suite.definition as FormDefinition);
  return { file, definition, cases: suite.cases };
});

describe.each(suites)('casos de conformidad de visibilidad y obligatoriedad: $file', ({ definition, cases }) => {
  it.each(cases.map((c) => [c.name, c] as const))('%s', (_name, testCase) => {
    const result = evaluateForm(definition, testCase.answers);
    expect(result.visible).toEqual(testCase.visible);
    expect(result.required).toEqual(testCase.required);
  });
});

describe('grafo de dependencias', () => {
  it('evalúa cada pregunta después de las que depende', () => {
    const order = evaluationOrder(spec.definition);
    expect(order.indexOf('openEnded')).toBeLessThan(order.indexOf('endDate'));
    expect(order.indexOf('loanReference')).toBeLessThan(order.indexOf('loanNotes'));
  });

  it('detecta las dependencias en círculo', () => {
    const definition: FormDefinition = {
      format: 1,
      sections: [{ title: 'A', elements: [
        { key: 'a', type: 'date', label: 'A', visibleIf: { question: 'b', op: 'empty' } },
        { key: 'b', type: 'date', label: 'B', visibleIf: { question: 'a', op: 'empty' } },
      ] }],
    };
    expect(() => evaluationOrder(definition)).toThrow(DependencyCycleError);
  });
});
