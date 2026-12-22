/**
 * @file Ejemplo 1. Leer una definición, ver qué preguntas se ven y validar un envío en la
 * pantalla, primero como borrador y después al enviarlo. Es el mismo caso que el ejemplo de PHP:
 * la pantalla avisa igual que comprobará el servidor.
 *
 * Se ejecuta con las pruebas: `cd ts && npm test` (fichero `tests/examples.test.ts`).
 */
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { evaluateForm, readDefinition, validateForm } from '../../ts/src/index.js';

/**
 * Ejecuta el ejemplo.
 *
 * @returns Las líneas que escribe el ejemplo.
 */
export function run(): string[] {
  const out: string[] = [];
  const file = join(dirname(fileURLToPath(import.meta.url)), '..', '..', 'spec', 'definitions', 'material-request.json5');

  // 1. La pantalla recibe la definición de la aplicación (aquí, de un fichero).
  const definition = readDefinition(readFileSync(file, 'utf8'));

  // 2. Un préstamo cuya fecha de devolución es anterior a la de inicio.
  const answers: Record<string, unknown> = {
    center: 1,
    department: 4,
    item: 'P-200',
    requestType: 'LOAN',
    quantity: 2,
    reason: 'Préstamo para una jornada',
    startDate: '2027-03-10',
    endDate: '2027-03-01',
  };

  // 3. Qué se ve y qué es obligatorio, para pintar el formulario.
  const evaluation = evaluateForm(definition, answers);
  out.push(`Preguntas visibles: ${evaluation.visible.join(', ')}`);
  out.push(`Obligatorias: ${evaluation.required.join(', ')}`);

  // 4. Como borrador no se comprueban las reglas entre preguntas.
  out.push(`Errores al guardar el borrador: ${validateForm(definition, answers, { submitting: false }).length}`);

  // 5. Al enviar, sí. Cada error trae la ruta de su pregunta para mostrarlo junto a ella.
  for (const error of validateForm(definition, answers)) {
    out.push(`Error al enviar: [${error.code}] ${error.path}: ${error.message}`);
  }

  // 6. Corregida la fecha, el envío es válido.
  answers['endDate'] = '2027-03-20';
  out.push(`Errores al enviar corregido: ${validateForm(definition, answers).length}`);
  return out;
}
