/**
 * @file La parte de pantalla es independiente: solo importa sus propios módulos y `json5`.
 * Nada de módulos de Node (se ejecuta en el navegador), de frameworks ni de una aplicación.
 */
import { readFileSync, readdirSync, statSync } from 'node:fs';
import { dirname, join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';

const srcDir = join(dirname(fileURLToPath(import.meta.url)), '..', 'src');

/**
 * Ficheros `.ts` de una carpeta y sus subcarpetas.
 *
 * @param dir - Carpeta.
 * @returns Rutas de los ficheros.
 */
function sourceFiles(dir: string): string[] {
  return readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);
    return statSync(path).isDirectory() ? sourceFiles(path) : path.endsWith('.ts') ? [path] : [];
  });
}

describe('independencia de la parte de pantalla', () => {
  it('solo importa sus propios módulos y json5', () => {
    const violations: string[] = [];
    for (const file of sourceFiles(srcDir)) {
      for (const [, module] of readFileSync(file, 'utf8').matchAll(/from\s+'([^']+)'/g)) {
        if (!module!.startsWith('.') && module !== 'json5') violations.push(`${relative(srcDir, file)} importa ${module}`);
      }
    }
    expect(violations).toEqual([]);
  });
});
