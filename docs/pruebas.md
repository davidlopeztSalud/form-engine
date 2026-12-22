# Mapa de pruebas

Para cada parte del diseño (`diseno.md`), qué pruebas la comprueban y qué falta por construir (M-32). Lo que comparten PHP y TypeScript se prueba con los mismos ficheros de `spec/`, así que las dos partes no pueden discrepar.

## Cómo se ejecutan

```bash
cd php && composer install && composer test     # Unit, Integration, Examples y Architecture
cd ts && npm ci && npm run typecheck && npm test  # incluye los ejemplos de examples/ts
```

La integración continua ejecuta las dos en cada rama y en cada pull request.

## Carpetas de pruebas

| Carpeta | Qué prueba |
|---------|------------|
| `php/tests/Unit`, `ts/tests/*.test.ts` | Cada componente por separado y la conformidad con los casos de `spec/` |
| `php/tests/Integration`, `ts/tests/integration.test.ts` | El motor entero por su API pública, con cada definición de ejemplo |
| `php/tests/Examples`, `ts/tests/examples.test.ts` | Ejecutan los ejemplos de `examples/` y comprueban lo que escriben |
| `php/tests/Architecture`, `ts/tests/architecture.test.ts` | Que el motor no dependa de ninguna aplicación, framework ni base de datos |

## Casos comunes de `spec/`

| Fichero | Qué fija | Lo prueban |
|---------|----------|------------|
| `definitions/*.json5` | Definiciones de ejemplo genéricas | Lector, esquema e integración |
| `expressions/expression-cases.json` | Resultado de cada expresión | `ExpressionEvaluatorTest`, `expressions.test.ts` |
| `visibility/*.json5` | Preguntas visibles y obligatorias | `VisibilityEvaluatorTest`, `visibility.test.ts` |
| `validation/*.json5` | Errores exactos: código, ruta, mensaje y parámetros | `ValidatorTest`, `validation.test.ts` |
| `check/*.json5` | Errores de la comprobación al publicar y versiones de las piezas | `PublicationCheckerTest` |
| `options/*.json5` | Opciones de los desplegables, su comprobación al enviar y qué volver a pedir | `OptionsTest`, `options.test.ts` |
| `messages/es.json` | Catálogo de mensajes | `ValidatorTest`, `validation.test.ts` |
| `schema/format-1.schema.json` | Forma de la definición | `SpecFilesTest`, `spec.test.ts`, `PublicationCheckerTest` (copia del paquete) |

Un ejemplo o un caso nuevo queda probado con solo añadir su fichero: las pruebas recorren las carpetas.

## Partes del diseño

| Parte del diseño | Pruebas | Estado |
|------------------|---------|--------|
| Formato de la definición, JSON5 y huella (M-02, M-26) | `DefinitionReaderTest`, integración | Construida |
| Esquema formal (M-12, M-35) | `spec.test.ts` valida los ejemplos con el esquema; en PHP, la comprobación al publicar | Construida |
| Lenguaje de expresiones y límites (M-13) | Casos de `spec/expressions` | Construida |
| Grafo de dependencias, visibilidad y obligatoriedad | Casos de `spec/visibility`, ciclos | Construida |
| Tipos de pregunta y validación (M-05, M-31) | Casos de `spec/validation`, integración, ejemplos 1 y 2 | Construida |
| Modelo de errores y mensajes (M-17) | `ValidationErrorTest`, catálogo común | Construida |
| Registro de piezas (M-07) | `PieceRegistryTest`, casos de `spec/check`, integración, ejemplo 2 | Construida |
| Versiones de las piezas (M-14) | `PieceRegistryTest`, `PublicationCheckerTest`, ejemplo 5 | `check()` las devuelve para guardarlas; usar las fijadas al validar envíos antiguos, pendiente |
| Registro de actividad (M-07) | Integración: anota sin guardar valores | Al leer y al validar; el resto, con los hooks |
| Configuración sin límites en el código (M-21, M-22) | `EngineConfigTest`, integración, ejemplo 3 | Construida |
| Independencia del motor (M-09, M-11) | Pruebas de arquitectura | Construida |
| Opciones de los desplegables mediante el adaptador `catalog` (M-04, M-11, M-34) | Casos de `spec/options`, `OptionsTest`, integración, ejemplo 4 | Construida |
| Otros adaptadores de entrada: precarga y valores calculados (M-04) | — | Pendiente |
| Comprobación al publicar (M-18, M-35) | Casos de `spec/check`, `PublicationCheckerTest`, integración, ejemplo 5 | Construida (eventos de hooks y circuitos, con su parte) |
| Otras herramientas: probar con respuestas y comparar versiones (M-18) | — | Pendiente (fase 2) |
| Hooks, eventos y adaptadores de salida (M-08, M-10, M-15) | Integración: avisa de que falta | Pendiente (fase 2) |
| Pruebas de contrato para adaptadores y hooks (M-19) | — | Pendiente (con los adaptadores y hooks) |
| Concurrencia (M-16) | — | Responsabilidad de la aplicación: se prueba en ella |

Cuando se construye una parte pendiente, se cambia su estado aquí y la comprobación «avisa de que falta» de las pruebas de integración se sustituye por sus pruebas.
