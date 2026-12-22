/**
 * @file Ejemplo 3. Cambiar la configuración sin tocar el código del motor: los límites por
 * defecto de los archivos. Una pregunta que indica sus propios límites los mantiene.
 */
import { defaultEngineConfig, readDefinition, validateForm, type EngineConfig } from '../../ts/src/index.js';

/**
 * Ejecuta el ejemplo.
 *
 * @returns Las líneas que escribe el ejemplo.
 */
export function run(): string[] {
  // La aplicación parte de la configuración por defecto y cambia lo que necesite.
  const config: EngineConfig = {
    ...defaultEngineConfig,
    attachments: { maxFiles: 1, maxMb: 2, types: ['application/pdf'] },
  };
  const definition = readDefinition(`{
    format: 1,
    sections: [{
      title: 'Documentación',
      elements: [
        // Sin límites propios: usa los de la configuración (1 archivo PDF de 2 MB).
        { key: 'report', type: 'file', label: 'Informe' },
        // Con límites propios.
        { key: 'photos', type: 'file', label: 'Fotos', maxFiles: 3, types: ['image/jpeg'] },
      ],
    }],
  }`);

  const pdf = (name: string) => ({ name, size: 1000, type: 'application/pdf' });
  const jpg = (name: string) => ({ name, size: 1000, type: 'image/jpeg' });
  const errors = validateForm(
    definition,
    { report: [pdf('a.pdf'), pdf('b.pdf')], photos: [jpg('1.jpg'), jpg('2.jpg')] },
    { config },
  );
  return errors.map((error) => `[${error.code}] ${error.path}: ${error.message}`);
}
