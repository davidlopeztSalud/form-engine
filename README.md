# form-engine

Motor de formularios independiente y reutilizable. Lee la definición de un formulario (escrita en [JSON5](https://json5.org/), que admite comentarios), pinta el formulario, aplica su lógica (condiciones, cálculos, filtros), valida las respuestas y produce sus salidas. No conoce la base de datos ni las pantallas de ninguna aplicación: se comunica con ellas solo a través de **adaptadores** y **hooks**.

> **Estado: en construcción (fase 1).** Ya funcionan, en PHP y en TypeScript: la lectura de la definición en JSON5 (con su huella), el lenguaje de expresiones, el cálculo de qué preguntas se ven y cuáles son obligatorias, los nueve tipos de pregunta, la validación de los envíos las opciones de los desplegables de catálogo mediante un adaptador de la aplicación y la comprobación de una definición antes de publicarla. Los hooks y las salidas son de la fase 2. El estado de cada parte está en `docs/pruebas.md`.

## Contenido

| Carpeta | Qué hay |
|---------|---------|
| `php/` | Paquete de Composer `hugf/form-engine` (espacio de nombres `Hugf\FormEngine`): la parte de servidor |
| `ts/` | Paquete de npm `@hugf/form-engine`: la parte de pantalla (TypeScript) |
| `spec/` | Lo que comparten las dos partes: el esquema de la definición (`schema/format-1.schema.json`), las definiciones de ejemplo genéricas (`definitions/*.json5`), el catálogo de mensajes (`messages/es.json`) y los casos de conformidad de las expresiones, la visibilidad y la validación |
| `examples/` | Ejemplos de uso en PHP y TypeScript, que se ejecutan en las pruebas |
| `docs/` | Diseño (`diseno.md`), registro de decisiones (`decisiones/registro.md`), mapa de pruebas (`pruebas.md`), decisiones técnicas (`adr/`) y guías |

## Principios

- **Minimalista:** un juego pequeño y cerrado de piezas.
- **Extensible:** cada pieza nueva (tipo de pregunta, regla, adaptador, hook) es una clase más, registrada en el registro de piezas, sin tocar las demás.
- **Declarativo:** la definición dice qué piezas usa y con qué parámetros; nunca contiene código. Se escribe en JSON5 para poder documentarla con comentarios; el esquema se aplica al resultado de leerla.
- **Sin acceso a datos:** el motor no lee ni escribe en ninguna base de datos. La definición se la entrega la aplicación, y cualquier otro dato lo pide a un adaptador de entrada que implementa la aplicación.
- **Sin límites fijados en el código:** todo límite es un parámetro de `EngineConfig` con su valor por defecto.
- **Compatible hacia atrás:** cada definición indica la versión de su formato, y cada pieza tiene versión; una versión publicada nunca cambia de comportamiento.

## Uso

Hay ejemplos completos en `examples/`.

```php
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Registry\PieceRegistry;

$engine = new FormEngine(EngineConfig::fromArray($config), PieceRegistry::withBuiltins(), $activityLog);
$engine->load($definitionJson5, $context);
$evaluation = $engine->evaluate($answers);                // preguntas visibles y obligatorias
$draftErrors = $engine->validate($answers, submitting: false); // borrador: solo los tipos
$errors = $engine->validate($answers);                    // envío: tipos, obligatorias y reglas
```

```ts
import { readDefinition, evaluateForm, validateForm } from '@hugf/form-engine';

const definition = readDefinition(source);
const { visible, required } = evaluateForm(definition, answers);
const errors = validateForm(definition, answers); // los mismos errores que el servidor
```

## Fases

1. **Núcleo:** lector del formato 1, esquema, expresiones, grafo de dependencias, validador, registro de piezas y los tipos de pregunta de los primeros formularios, con sus pruebas, el modelo de errores y las funciones de validación.
2. **Extensión:** hooks (observador, filtro y veto), registro de actividad, vista previa y comparación de versiones.
3. **A demanda:** el resto de piezas, cuando algún formulario las necesite.

## Desarrollo

```bash
# Servidor (PHP 8.3)
cd php && composer install && composer test

# Pantalla (Node 22 o superior)
cd ts && npm ci && npm run typecheck && npm test
```

Ejemplos: `spec/definitions` tiene definiciones genéricas (una mínima, una solicitud de material y una inscripción a un curso). Las pruebas de PHP y TypeScript recorren todos los ficheros de `spec/`, así que añadir un ejemplo es añadir su fichero.

Flujo de trabajo: Git Flow (`main`, `develop` y una rama `feature/*` por tarea, con su Issue y su pull request); ver `CLAUDE.md`.

Convenciones: código, identificadores y estructura de la definición (claves, tipos de pregunta, operadores, códigos de error) en inglés; solo los textos que ve el usuario van en español. Documentación y comentarios en español, con PHPDoc en PHP y [JSDoc](https://jsdoc.app/) en TypeScript; `CHANGELOG.md` con [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/) y versiones SemVer.
