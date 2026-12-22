# Ejemplos de uso

Ejemplos pequeños y completos de cómo usa el motor una aplicación, en PHP (servidor) y en TypeScript (pantalla). Usan las definiciones genéricas de `spec/definitions` o una escrita en el propio ejemplo.

Todos se ejecutan en las pruebas y se comprueba lo que escriben (`php/tests/Examples` y `ts/tests/examples.test.ts`), así que siempre funcionan con la versión actual del motor.

| Ejemplo | Qué enseña |
|---------|------------|
| `01-validate-submission` | Cargar una definición, ver qué preguntas se ven y validar un envío como borrador y al enviarlo |
| `02-custom-question-type` | Añadir un tipo de pregunta propio de la aplicación (`email`) sin tocar el motor |
| `03-configuration` | Cambiar los límites por defecto (archivos) sin tocar el código, y qué pasa con una configuración no válida |
| `04-dependent-dropdowns` | Desplegables de catálogo que dependen unos de otros: el adaptador `catalog` de la aplicación (PHP), cuándo pedir las opciones y qué volver a pedir al cambiar una respuesta (TypeScript) |
| `05-check-before-publishing` | Comprobar una definición escrita a mano antes de publicarla, y qué piezas usa (solo PHP: publicar es cosa del servidor) |

## Ejecutarlos

```bash
# PHP, desde la raíz del repositorio (tras composer install en php/)
php examples/php/01-validate-submission.php

# TypeScript: se ejecutan con las pruebas
cd ts && npx vitest run tests/examples.test.ts
```

## Añadir un ejemplo

1. Escribirlo en `examples/php` y, si tiene sentido en pantalla, en `examples/ts` (exportando una función `run()` que devuelve las líneas que escribe).
2. Añadir lo que debe escribir a `php/tests/Examples/ExamplesTest.php` y a `ts/tests/examples.test.ts`. La prueba de PHP falla si hay un ejemplo sin su prueba.
3. Añadirlo a la tabla de arriba.
