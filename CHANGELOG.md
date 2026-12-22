# Registro de cambios

Todos los cambios relevantes de este paquete se anotan aquí. El formato sigue [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y el paquete usa [versionado semántico](https://semver.org/lang/es/).

## [Sin publicar]

### Añadido

- Documentación propia del motor: diseño (`docs/diseno.md`) y registro de decisiones (`docs/decisiones/registro.md`, M-xx), independientes de cualquier aplicación.
- Documentación genérica: el diseño, el registro (M-29 y M-30), el README, el ADR-001 y `CLAUDE.md` usan ejemplos neutros y recogen el flujo de trabajo (Git Flow, Issues y ramas).
- Evaluador del lenguaje de expresiones en PHP (`ExpressionEvaluator`) y TypeScript (`evaluate`), con límites de anidamiento y comparaciones tomados de la configuración, y 31 casos de conformidad comunes en `spec/`.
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

- `spec/` solo usa ejemplos genéricos: definiciones `minimal`, `material-request` y `course-registration`, y casos de visibilidad y de expresiones sobre ellas. Las pruebas de PHP y TypeScript recorren todas las definiciones y todos los ficheros de casos.
- Puntos de extensión `submission.open`, `submission.save` y `submission.submit`, y `EngineContext::submissionId()`, en lugar de los nombres ligados a una aplicación.

### Seguridad

- `ts/.npmrc` con `ignore-scripts=true` y `audit=true`; la integración continua ejecuta `npm audit` y `lockfile-lint`.
- Vitest 5, que corrige las vulnerabilidades de Vitest 3 y de `tinypool`.
