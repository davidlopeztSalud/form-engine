# CLAUDE.md — contexto de trabajo de form-engine

Este archivo es para el asistente de IA. El motor es independiente y reutilizable: su memoria y su documentación están en este repositorio y no dependen de ninguna aplicación (M-28).

## Fuentes de verdad (por orden)

1. `docs/diseno.md`: diseño del motor (formato de la definición, arquitectura, piezas, hooks, acceso a datos, garantías, configuración y diagramas).
2. `docs/decisiones/registro.md`: decisiones **M-xx** con su motivo y pendientes **PM-xx**. Una decisión nueva sobre el motor se registra aquí, con su motivo, en la misma sesión en que se toma, y se refleja en `docs/diseno.md`.
3. `docs/adr/`: decisiones técnicas de implementación (estructura del paquete, herramientas).
4. `spec/`: lo que comparten PHP y TypeScript (esquema, definiciones de ejemplo genéricas, catálogo de mensajes y casos de conformidad).
5. `docs/pruebas.md`: qué pruebas comprueban cada parte del diseño y qué falta por construir.
6. Lo que diga el equipo en el chat. Si contradice lo anterior, avisar y proponer el cambio.

Lo que una aplicación decida sobre **cómo usa** el motor (sus tablas, sus formularios, sus pantallas) se documenta en esa aplicación, no aquí. Lo que solo afecta al motor (este repositorio, su formato, su CI) no se registra en las aplicaciones.

## Reglas

- El motor es **independiente**: nada de frameworks, de clases de una aplicación ni de acceso a base de datos. La prueba `IndependenceTest` lo vigila.
- Todo es **genérico** (M-29): ni la documentación, ni `spec/`, ni el código usan formularios o nombres de una aplicación concreta. Los ejemplos son neutros (solicitud de material, inscripción a un curso…). Las pruebas recorren todos los ficheros de `spec/`: un ejemplo nuevo queda probado con solo añadirlo.
- Identificadores del código y estructura de la definición (claves del JSON, tipos de pregunta, operadores, códigos de error) en **inglés**. En **español** solo los textos que ve el usuario (etiquetas, ayudas, mensajes), la documentación y los comentarios.
- Comentarios de documentación: PHPDoc en PHP y [JSDoc](https://jsdoc.app/) en TypeScript, en español, en todo lo exportado o público.
- Ningún límite en el código: todo es un parámetro de `EngineConfig` con valor por defecto.
- Una pieza publicada no cambia su comportamiento: si cambia, nueva versión mayor.
- Lo que comparten PHP y TypeScript vive en `spec/`, y las dos partes lo prueban: dan exactamente el mismo resultado (también los mensajes de error).
- Ejemplos y pruebas (M-32): `examples/` tiene ejemplos de uso en PHP y TypeScript, y cada uno tiene su prueba que comprueba lo que escribe. Cada parte del diseño tiene pruebas unitarias, de conformidad (`spec/`) y de integración; al construir una parte, se actualiza `docs/pruebas.md`.
- PHPUnit no se puede instalar en la sesión del asistente (Packagist y phar.phpunit.de están bloqueados): se comprueba con scripts locales y la integración continua ejecuta PHPUnit.
- Las definiciones de formularios se escriben en **JSON5** (con comentarios). El esquema JSON se aplica al resultado de leerlas. La aplicación guarda el JSON5 original y el resultado ya leído.
- El repositorio usa identificadores **SHA-256**. Cualquier clon o copia nueva debe crearse con `--object-format=sha256`, y la integración continua necesita `actions/checkout` v6.0.3 o posterior.
- Git Flow (M-30):
  - Ramas `main` y `develop`. Cada tarea en su rama `feature/*`, que sale de `develop` y vuelve a `develop` por pull request, con los tests pasando. `release/*` y `hotfix/*` según Git Flow. Nunca fusiones directas.
  - Una tarea = una rama = una pull request, pequeña, explicada y vinculada a su Issue (`Closes #n`). Se recomienda *Squash and merge*.
  - Todo mensaje de commit empieza por la etiqueta de la parte afectada (`Esqueleto:`, `Expresiones:`, `CI:`, `Documentación:`…), en español e imperativo.
  - `CHANGELOG.md` (Keep a Changelog y SemVer): cada pull request añade su línea en *Sin publicar*.
  - npm: `.npmrc` con `ignore-scripts=true` y `audit=true`; `npm ci`, `npm audit` y `lockfile-lint` en la integración continua.
  - Los Issues los cierra el asistente, con un comentario que remite a la pull request, cuando el equipo la fusiona: la rama por defecto es `main` y las pull requests van a `develop`, así que GitHub no los cierra solos.
  - Las ramas se borran después de fusionarlas si no se van a usar más. El proxy de la sesión del asistente puede no dejar borrar ramas remotas: entonces se avisa al equipo.
  - Las pull requests y los Issues se crean con la API de GitHub (`curl` con `Content-Type: application/json`).
- Autor de los commits: la persona del equipo que dirige la sesión (David López Tomuta <368919838+davidlopeztSalud@users.noreply.github.com>); Claude como coautor (`Co-Authored-By: Claude <noreply@anthropic.com>`). No abrir pull requests si el equipo no lo pide.

## Comandos

```bash
cd php && composer install && composer test
cd ts && npm ci && npm run typecheck && npm test && npm run build
```
