/**
 * @file Pruebas de integración: la parte de pantalla entera a través de su API pública
 * (`src/index.ts`), como la usa una aplicación, con cada definición de ejemplo de
 * `spec/definitions`. El mapa de qué parte del diseño prueba cada cosa está en `docs/pruebas.md`.
 */
import { readFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import * as engine from '../src/index.js';

const definitionsDir = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec', 'definitions');
const files = readdirSync(definitionsDir).filter((file) => file.endsWith('.json5')).sort();

describe.each(files)('ciclo completo con %s', (file) => {
  const definition = engine.readDefinition(readFileSync(join(definitionsDir, file), 'utf8'));

  it('un borrador vacío nunca tiene errores', () => {
    expect(engine.validateForm(definition, {}, { submitting: false })).toEqual([]);
  });

  it('al enviar vacío, los errores son exactamente las obligatorias visibles', () => {
    const { required } = engine.evaluateForm(definition, {});
    expect(engine.validateForm(definition, {}).map((error) => error.path)).toEqual(required);
  });
});

describe('lector de la definición (versión del formato)', () => {
  it('no lee un formato desconocido', () => {
    expect(() => engine.readDefinition('{ format: 99, sections: [] }')).toThrow(engine.InvalidDefinitionError);
  });

  it('no lee algo que no es JSON5', () => {
    expect(() => engine.readDefinition('{ format: 1,')).toThrow(engine.InvalidDefinitionError);
  });

  it('admite los mismos formatos que el servidor', () => {
    expect(engine.supportedFormats).toEqual([1]);
  });
});

describe('registro de tipos de pregunta', () => {
  const definition = engine.readDefinition(
    "{ format: 1, sections: [{ title: 'A', elements: [{ key: 'a', type: 'signature', label: 'A' }] }] }",
  );

  it('un tipo que no está registrado no se puede usar', () => {
    expect(() => engine.validateForm(definition, { a: 'x' })).toThrow(/no está registrado/);
  });

  it('trae los nueve tipos incluidos, todos en su versión 1', () => {
    expect(engine.builtinQuestionTypes.map((type) => `${type.name}@${type.version}`).sort()).toEqual([
      'catalog@1', 'choice@1', 'date@1', 'file@1', 'long_text@1', 'number@1', 'short_text@1', 'table@1', 'yes_no@1',
    ]);
  });
});

describe('configuración', () => {
  it('los límites de los archivos salen de la configuración', () => {
    const definition = engine.readDefinition(
      "{ format: 1, sections: [{ title: 'A', elements: [{ key: 'f', type: 'file', label: 'F' }] }] }",
    );
    const config = { ...engine.defaultEngineConfig, attachments: { maxFiles: 1, maxMb: 1, types: ['text/plain'] } };
    const errors = engine.validateForm(
      definition,
      { f: [{ name: 'a.txt', size: 1, type: 'text/plain' }, { name: 'b.pdf', size: 1, type: 'application/pdf' }] },
      { config },
    );
    expect(errors.map((error) => `${error.code} ${error.path}`)).toEqual(['INVALID_ATTACHMENT f', 'INVALID_ATTACHMENT f[1]']);
  });

  it('los valores por defecto son los mismos que en el servidor', () => {
    expect(engine.defaultEngineConfig).toEqual({
      hookTimeoutMs: 2000,
      hookTimeoutMaxMs: 30000,
      maxEventDepth: 3,
      maxExpressionDepth: 10,
      maxExpressionComparisons: 50,
      attachments: {
        maxFiles: 5,
        maxMb: 10,
        types: ['application/pdf', 'image/jpeg', 'image/png', 'image/bmp', 'image/gif', 'image/tiff', 'image/webp'],
      },
    });
  });
});

describe('API pública', () => {
  it('exporta todo lo que necesita una aplicación', () => {
    for (const name of [
      'readDefinition', 'evaluateForm', 'validateForm', 'evaluate', 'evaluationOrder', 'questionTypeRegistry',
      'builtinQuestionTypes', 'BaseQuestionType', 'ValidationContext', 'formatMessage', 'messages', 'ErrorCode',
      'defaultEngineConfig',
    ]) {
      expect(engine, name).toHaveProperty(name);
    }
  });
});
