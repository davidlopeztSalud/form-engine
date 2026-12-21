# CLAUDE.md — contexto de trabajo de form-engine

Este archivo es para el asistente de IA. El diseño completo del motor está en el documento técnico del proyecto Tickets (repositorio TRAMITES_HUGF, `docs/diseno/diseno-tecnico.md`, apartados *Motor de formularios* y *Garantías del motor*), con sus decisiones D-173 a D-201 en `docs/decisiones/registro.md`. Si algo de aquí contradice ese diseño, avisar y proponer el cambio.

## Reglas

- El motor es **independiente**: nada de Laravel, de clases de una aplicación ni de acceso a base de datos. La prueba `IndependenceTest` lo vigila.
- Identificadores del código y estructura de la definición (claves del JSON, tipos de pregunta, operadores, códigos de error) en **inglés**. En **español** solo los textos que ve el usuario (etiquetas, ayudas, mensajes), la documentación y los comentarios.
- Comentarios de documentación: PHPDoc en PHP y [JSDoc](https://jsdoc.app/) en TypeScript, en español, en todo lo exportado o público.
- Ningún límite en el código: todo es un parámetro de `EngineConfig` con valor por defecto.
- Una pieza publicada no cambia su comportamiento: si cambia, nueva versión mayor.
- Lo que comparten PHP y TypeScript vive en `spec/`, y las dos partes lo prueban.
- Las definiciones de formularios se escriben en **JSON5** (con comentarios). El esquema JSON se aplica al resultado de leerlas. La aplicación guarda el JSON5 original y el resultado ya leído.
- El repositorio usa identificadores **SHA-256**. Cualquier clon o copia nueva debe crearse con `--object-format=sha256`, y la integración continua necesita `actions/checkout` v6.0.3 o posterior.
- Git Flow, igual que la aplicación Tickets:
  - Ramas `main` y `develop`. Cada tarea en su rama `feature/*`, que sale de `develop` y vuelve a `develop` por pull request, con los tests pasando. `release/*` y `hotfix/*` según Git Flow. Nunca fusiones directas.
  - Una tarea = una rama = una pull request, pequeña, explicada y vinculada a su Issue (`Closes #n`). Se recomienda *Squash and merge*.
  - Todo mensaje de commit empieza por la etiqueta de la parte afectada (`Esqueleto:`, `Expresiones:`, `CI:`, `Documentación:`…), en español e imperativo.
  - `CHANGELOG.md` (Keep a Changelog y SemVer): cada pull request añade su línea en *Sin publicar*.
  - npm: `.npmrc` con `ignore-scripts=true` y `audit=true`; `npm ci`, `npm audit` y `lockfile-lint` en la integración continua.
- Autor de los commits: la persona del equipo que dirige la sesión; Claude como coautor (`Co-Authored-By: Claude <noreply@anthropic.com>`). No abrir pull requests si el equipo no lo pide.

## Comandos

```bash
cd php && composer install && composer test
cd ts && npm ci && npm run typecheck && npm test && npm run build
```
