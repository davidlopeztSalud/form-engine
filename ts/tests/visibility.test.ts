/**
 * @file Pruebas de visibilidad y obligatoriedad: conformidad con los casos comunes y grafo.
 */
import { readFileSync } from 'node:fs';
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

const file = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec', 'visibility', 'visibility-cases.json5');
const spec = JSON5.parse(readFileSync(file, 'utf8')) as { definition: FormDefinition; cases: VisibilityCase[] };

describe('casos de conformidad de visibilidad y obligatoriedad', () => {
  it.each(spec.cases.map((c) => [c.name, c] as const))('%s', (_name, testCase) => {
    const result = evaluateForm(spec.definition, testCase.answers);
    expect(result.visible).toEqual(testCase.visible);
    expect(result.required).toEqual(testCase.required);
  });
});

describe('grafo de dependencias', () => {
  it('evalúa cada pregunta después de las que depende', () => {
    const order = evaluationOrder(spec.definition);
    expect(order.indexOf('indefinite')).toBeLessThan(order.indexOf('unlockDate'));
    expect(order.indexOf('currentSchedule')).toBeLessThan(order.indexOf('currentReason'));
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
