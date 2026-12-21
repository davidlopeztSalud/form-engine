import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';
import Ajv2020 from 'ajv/dist/2020.js';
import type { FormDefinition } from '../src/index.js';

const spec = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec');
const read = (path: string): unknown => JSON.parse(readFileSync(join(spec, path), 'utf8'));

describe('esquema del formato 1', () => {
  const ajv = new Ajv2020({ allErrors: true, strict: false });
  const validate = ajv.compile(read('schema/formato-1.schema.json') as object);

  it('admite la definición de referencia de la Solicitud de modificación de planificación de agendas', () => {
    const ok = validate(read('definitions/modificacion-planificacion-agendas.json'));
    expect(validate.errors ?? []).toEqual([]);
    expect(ok).toBe(true);
  });

  it('rechaza una definición sin secciones', () => {
    expect(validate({ formato: 1, secciones: [] })).toBe(false);
  });

  it('rechaza una pregunta buscable que no es personal', () => {
    const definicion = {
      formato: 1,
      secciones: [{ titulo: 'A', elementos: [{ clave: 'x', tipo: 'texto_corto', etiqueta: 'X', buscable: true }] }],
    };
    expect(validate(definicion)).toBe(false);
  });

  it('rechaza un operador que no existe', () => {
    const definicion = {
      formato: 1,
      secciones: [{ titulo: 'A', elementos: [
        { clave: 'x', tipo: 'texto_corto', etiqueta: 'X', visible_si: { pregunta: 'y', op: 'parecido', valor: 1 } },
      ] }],
    };
    expect(validate(definicion)).toBe(false);
  });

  it('los tipos de TypeScript aceptan la definición de referencia', () => {
    const definicion = read('definitions/modificacion-planificacion-agendas.json') as FormDefinition;
    expect(definicion.formato).toBe(1);
  });
});

describe('casos de conformidad del lenguaje de expresiones', () => {
  it('son JSON válido y todos tienen resultado esperado', () => {
    const { casos } = read('expressions/expresiones.casos.json') as { casos: { nombre: string; esperado: boolean }[] };
    expect(casos.length).toBeGreaterThan(0);
    for (const caso of casos) expect(typeof caso.esperado).toBe('boolean');
  });

  it.todo('el evaluador de pantalla da el resultado esperado en todos (fase 1)');
});
