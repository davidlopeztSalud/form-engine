# Registro de cambios

Todos los cambios relevantes de este paquete se anotan aquí. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el paquete usa [versionado semántico](https://semver.org/lang/es/).

## [Sin publicar]

### Añadido

- Comprobación al publicar (M-35): `FormEngine::check()` devuelve un `CheckResult` con los errores `INVALID_DEFINITION` (lectura, esquema con `opis/json-schema` y significado) y las versiones de las piezas que usa la definición. Casos comunes en `spec/check`, mensajes en el catálogo común y ejemplo 5. Dependencia nueva: `opis/json-schema` ^2.6.
- Opciones de los desplegables de catálogo (M-34): `FormEngine::options()` con el adaptador de entrada `catalog`, filtradas por las respuestas de las que dependen y con caché dentro de la petición; al enviar, comprobación de que las opciones elegidas son válidas (`INVALID_OPTION`). `ArrayCatalogAdapter` en PHP; `canLoadOptions()` y `catalogDependents()` en TypeScript. Casos comunes en `spec/options` y ejemplo 4 (desplegables dependientes).
- Documentación propia del motor: diseño (`docs/diseno.md`) y registro de decisiones (`docs/decisiones/registro.md`, M-xx), independientes de cualquier aplicación.
- Documentación genérica: el diseño, el registro (M-29 y M-30), el README, el ADR-001 y `CLAUDE.md` usan ejemplos neutros y recogen el flujo de trabajo (Git Flow, Issues y ramas).
- Evaluador del lenguaje de expresiones en PHP (`ExpressionEvaluator`) y TypeScript (`evaluate`), con límites de anidamiento y comparaciones tomados de la configuración, y 31 casos de conformidad comunes en `spec/`.
- Tipos de pregunta incluidos en PHP y TypeScript (`short_text`, `long_text`, `number`, `date`, `yes_no`, `choice`, `catalog`, `table` y `file`) y validación de los envíos: `FormEngine::validate()` en PHP y `validateForm()` en TypeScript, como borrador o al enviar, con los mismos errores y mensajes (`spec/messages/es.json`) y 45 casos de conformidad comunes en `spec/validation`.
- `PieceRegistry::withBuiltins()`, `MemoryActivityLog` y `SimpleContext` en PHP; `readDefinition()` y `questionTypeRegistry()` en TypeScript.
- Definición de ejemplo `question-types.json5` con todos los tipos de pregunta.
- Ejemplos de uso en `examples/` (PHP y TypeScript), ejecutados en las pruebas; pruebas de integración de punta a punta; prueba de independencia de la parte de TypeScript, y mapa de pruebas (`docs/pruebas.md`). Decisiones M-31 y M-32.
- `DefinitionReader` y `FormDefinition`: lectura de la definición en JSON5 (formato 1), acceso a sus preguntas y huella SHA-256 de su representación canónica, que no depende de los comentarios, del formato del texto ni del orden de las claves.
- `FormEngine::load()` lee la definición y lo anota en el registro de actividad.
- `DependencyGraph` (orden de evaluación y detección de dependencias en círculo), `VisibilityEvaluator` y `FormEngine::evaluate()`: qué preguntas se ven y cuáles son obligatorias; una pregunta oculta cuenta como vacía. En PHP (`DependencyGraph`, `VisibilityEvaluator`) y TypeScript (`evaluationOrder`, `evaluateForm`), con los mismos casos de conformidad en `spec/visibility/`.
- Esqueleto del motor: paquete de PHP `hugf/form-engine` y de npm `@hugf/form-engine`.
- Interfaces de las piezas: `QuestionType`, `Rule`, `InputAdapter`, `OutputAdapter`, `Hook` y `ActivityLog`.
- `PieceRegistry` con piezas por nombre y versión.
- `EngineConfig` con todos los límites configurables y el tiempo máximo de cada hook por prioridad.
- Modelo de errores común (`ValidationError`, códigos iniciales).
- Eventos y puntos de extensión (`Event`, `ExtensionPoint`, `HookKind`, `HookScope`).
- Fachada `FormEngine` con sus métodos declarados (lógica pendiente de la fase 1).
- Esquema JSON del formato 1, definición de referencia en JSON5 y casos de conformidad de las expresiones en `spec/`, con la estructura en inglés.
- Lectura de JSON5 con `colinodell/json5` (PHP) y `json5` (TypeScript).
- Pruebas base, prueba de independencia e integración continua.

### Cambiado

- Decisiones M-36 y M-37: modelo de entradas y cálculos (precarga, datos extra de las opciones, fórmulas puras y adaptador de cálculo en el servidor) y plazos y tratamiento de fallos de los adaptadores.
- El esquema del formato 1 usa `if/then/else` en lugar de `oneOf` (acepta lo mismo, con errores más precisos). `FormEngine::check()` devuelve un `CheckResult` en lugar de una lista.
- Decisión M-33: los hooks se ejecutan mediante un decorador que aplica el motor a cada pieza registrada, en los momentos `before`, `after` y `error`, con eventos intermedios que declara cada pieza.
- `QuestionType::validate()` recibe un `ValidationContext`, y `excelColumns()` pasa a `exportColumns()`. Mensajes de validación redactados para que valgan con cualquier número.
- `spec/` solo usa ejemplos genéricos: definiciones `minimal`, `material-request` y `course-registration`, y casos de visibilidad y de expresiones sobre ellas. Las pruebas de PHP y TypeScript recorren todas las definiciones y todos los ficheros de casos.
- Puntos de extensión `submission.open`, `submission.save` y `submission.submit`, y `EngineContext::submissionId()`, en lugar de los nombres ligados a una aplicación.

### Seguridad

- `ts/.npmrc` con `ignore-scripts=true` y `audit=true`; la integración continua ejecuta `npm audit` y `lockfile-lint`.
- Vitest 5, que corrige las vulnerabilidades de Vitest 3 y de `tinypool`.
