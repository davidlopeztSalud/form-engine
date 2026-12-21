/**
 * @file Pruebas del evaluador de expresiones: conformidad con los casos comunes y límites.
 */
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import { evaluate, checkLimits, ExpressionLimitError, type Expression } from '../src/index.js';

interface ExpressionCase {
  name: string;
  expression: Expression;
  answers: Record<string, unknown>;
  expected: boolean;
}

const casesFile = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec', 'expressions', 'expression-cases.json');
const { cases } = JSON.parse(readFileSync(casesFile, 'utf8')) as { cases: ExpressionCase[] };

describe('casos de conformidad del lenguaje de expresiones', () => {
  it.each(cases.map((c) => [c.name, c] as const))('%s', (_name, testCase) => {
    expect(evaluate(testCase.expression, testCase.answers)).toBe(testCase.expected);
  });
});

describe('límites de las expresiones', () => {
  /**
   * Crea una expresión anidada con `not` hasta la profundidad pedida.
   * @param depth - Niveles totales, contando la comparación final.
   * @returns Expresión anidada.
   */
  const nested = (depth: number): Expression => {
    let e: Expression = { question: 'a', op: 'empty' };
    for (let i = 1; i < depth; i++) e = { not: e };
    return e;
  };

  it('admite hasta el máximo de niveles', () => {
    expect(() => checkLimits(nested(10))).not.toThrow();
  });

  it('rechaza más niveles que el máximo', () => {
    expect(() => checkLimits(nested(11))).toThrow(ExpressionLimitError);
  });

  it('rechaza más comparaciones que el máximo', () => {
    const many: Expression = { all: Array.from({ length: 51 }, () => ({ question: 'a', op: 'empty' as const })) };
    expect(() => checkLimits(many)).toThrow(ExpressionLimitError);
  });

  it('usa los límites que se le pasan', () => {
    expect(() => checkLimits(nested(3), { maxDepth: 2, maxComparisons: 50 })).toThrow(ExpressionLimitError);
  });
});
