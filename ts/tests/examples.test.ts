/**
 * @file Ejecuta los ejemplos de `examples/ts` y comprueba lo que escriben. Si un cambio del motor
 * rompe un ejemplo, falla esta prueba. Los ejemplos de PHP dan las mismas líneas.
 */
import { run as validateSubmission } from '../../examples/ts/01-validate-submission.js';
import { run as customQuestionType } from '../../examples/ts/02-custom-question-type.js';
import { run as configuration } from '../../examples/ts/03-configuration.js';
import { run as dependentDropdowns } from '../../examples/ts/04-dependent-dropdowns.js';
import { readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const tested = ['01-validate-submission.ts', '02-custom-question-type.ts', '03-configuration.ts', '04-dependent-dropdowns.ts'];

describe('ejemplos de uso', () => {
  it('01: validar un envío como borrador y al enviarlo', () => {
    expect(validateSubmission()).toEqual([
      'Preguntas visibles: center, department, item, requestType, quantity, urgent, urgencyReason, startDate, endDate, reason',
      'Obligatorias: center, department, item, requestType, quantity, startDate, endDate, reason',
      'Errores al guardar el borrador: 0',
      'Error al enviar: [RULE] endDate: La fecha de devolución no puede ser anterior a la de inicio.',
      'Errores al enviar corregido: 0',
    ]);
  });

  it('02: un tipo de pregunta propio', () => {
    expect(customQuestionType()).toEqual([
      'persona@example.invalid: correcto',
      'no-es-un-correo: [INVALID_EMAIL] Indique una dirección de correo válida.',
    ]);
  });

  it('todos los ejemplos tienen su prueba', () => {
    const dir = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'examples', 'ts');
    expect(readdirSync(dir).filter((file) => file.endsWith('.ts')).sort()).toEqual(tested);
  });

  it('03: configuración de los límites de los archivos', () => {
    expect(configuration()).toEqual(['[INVALID_ATTACHMENT] report: El número máximo de archivos es 1.']);
  });

  it('04: desplegables dependientes', () => {
    expect(dependentDropdowns()).toEqual([
      'item: todavía no (falta una respuesta de la que depende)',
      'department: Compras, Almacén',
      'item: Proyector',
      'Al cambiar el centro hay que volver a pedir: department, item',
      'department: Mantenimiento',
    ]);
  });
});
