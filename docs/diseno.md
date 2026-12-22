# Diseño del motor de formularios

Este documento describe el motor tal como lo puede usar cualquier aplicación. Las decisiones que lo justifican están en `decisiones/registro.md` (M-xx). Dos términos que se usan en todo el documento:

- **Aplicación anfitriona:** la aplicación que usa el motor. Guarda las definiciones y las respuestas, gestiona usuarios y permisos, y aporta sus adaptadores y hooks.
- **Envío** (*submission*): un formulario que un usuario rellena, guarda como borrador o envía. Si la aplicación tiene un circuito de pasos, el envío lo recorre.

Los ejemplos usan las definiciones genéricas de `spec/definitions` (una solicitud de material y una inscripción a un curso).

## Formato de la definición

La definición de un formulario se escribe en **JSON5** (M-26), con la estructura en inglés y los textos que ve el usuario en español (M-25). Su forma formal es el esquema `spec/schema/format-1.schema.json` (M-12); estos son sus tipos:

```ts
/**
 * Lenguaje de expresiones, pequeño y cerrado (M-09, M-13).
 * Una comparación con una respuesta vacía u oculta es falsa, salvo `empty`.
 */
type Expression =
  | { all: Expression[] } | { any: Expression[] } | { not: Expression }
  | { question: string; op: "eq" | "neq" | "in" | "contains" | "empty" | "gt" | "gte" | "lt" | "lte";
      value?: unknown };                           // un valor fijo o { question: "otherKey" }

/** Propiedades comunes a todas las preguntas. */
type QuestionBase = {
  key: string;                                     // identificador estable entre versiones
  label: string;                                   // texto que ve el usuario (en español)
  required?: boolean;
  visibleIf?: Expression;                          // pregunta condicional (M-01)
  requiredIf?: Expression;
  personal?: boolean;                              // se guarda cifrada
  searchable?: boolean;                            // índice ciego; solo si es personal
  input?: { adapter: string; parameters?: object }; // valor precargado o calculado (M-04)
};

type Question = QuestionBase & (
  | { type: "short_text" | "long_text"; maxLength?: number }
  | { type: "number"; min?: number; max?: number; decimals?: number }
  | { type: "date" }
  | { type: "yes_no" }
  | { type: "choice"; multiple?: boolean; display?: "dropdown" | "buttons" | "checkboxes";
      options: { value: string; label: string }[] }
  | { type: "catalog"; catalog: string; multiple?: boolean;
      dependsOn?: string[];                        // filtra por las opciones elegidas en otras preguntas
      uniqueInCatalog?: boolean }                  // si se escribe un valor nuevo, no puede existir ya
  | { type: "table"; columns: Question[]; minRows?: number; maxRows?: number }
  | { type: "file"; maxFiles?: number; maxMb?: number; types?: string[] }
);

type Element = Question | { type: "info_text"; text: string; visibleIf?: Expression };

/** Definición de una versión de formulario. */
type FormDefinition = {
  format: 1;                                       // versión del formato (M-02)
  sections: { title: string; help?: string; visibleIf?: Expression; elements: Element[] }[];
  rules?: { when?: Expression; requires: Expression; message: string }[]; // validaciones entre preguntas
  attachments?: { maxFiles?: number; maxMb?: number; types?: string[] } | false; // por defecto 5 × 10 MB, PDF o imagen
  outputs?: { event: string; adapter: string; when?: Expression; parameters?: object }[]; // M-04
  hooks?: { event: string; hook: string; parameters?: object; timeoutMs?: number }[];    // M-08, M-22
};
```

Ejemplo, la definición de ejemplo `spec/definitions/material-request.json5` (hay más en esa carpeta):

```json5
// Solicitud de material: definición de ejemplo genérica.
// Cubre secciones, desplegables de catálogo que dependen de otros, una sección
// condicional, texto informativo, requiredIf y una regla entre dos fechas.
// Las claves van en inglés; los textos que ve el usuario, en español.
{
  format: 1,
  sections: [
    {
      title: 'Destino',
      elements: [
        { key: 'center', type: 'catalog', catalog: 'CENTERS', label: 'Centro', required: true },
        // Solo los departamentos del centro elegido.
        { key: 'department', type: 'catalog', catalog: 'DEPARTMENTS', label: 'Departamento', required: true, dependsOn: ['center'] },
        // Solo los artículos del departamento elegido.
        { key: 'item', type: 'catalog', catalog: 'ITEMS', label: 'Artículo', required: true, dependsOn: ['department'] },
      ],
    },
    {
      title: 'Pedido',
      elements: [
        { key: 'requestType', type: 'choice', label: 'Tipo de solicitud', required: true,
          options: [{ value: 'PURCHASE', label: 'Compra' }, { value: 'LOAN', label: 'Préstamo' }] },
        { key: 'quantity', type: 'number', label: 'Cantidad', required: true, min: 1 },
        { key: 'urgent', type: 'yes_no', label: 'Urgente' },
        { key: 'urgencyReason', type: 'long_text', label: 'Motivo de la urgencia', maxLength: 500,
          requiredIf: { question: 'urgent', op: 'eq', value: true } },
      ],
    },
    {
      title: 'Préstamo',
      // Toda la sección solo se ve en un préstamo.
      visibleIf: { question: 'requestType', op: 'eq', value: 'LOAN' },
      elements: [
        { type: 'info_text', text: 'Indique cuándo necesita el material y cuándo lo devolverá.' },
        { key: 'startDate', type: 'date', label: 'Fecha de inicio', required: true },
        { key: 'endDate', type: 'date', label: 'Fecha de devolución', required: true },
      ],
    },
    {
      title: 'Observaciones',
      elements: [
        { key: 'reason', type: 'long_text', label: 'Justificación', required: true, maxLength: 2000 },
      ],
    },
  ],
  rules: [
    {
      // Solo se comprueba si hay las dos fechas.
      when: { all: [
        { not: { question: 'startDate', op: 'empty' } },
        { not: { question: 'endDate', op: 'empty' } },
      ] },
      requires: { question: 'endDate', op: 'gte', value: { question: 'startDate' } },
      message: 'La fecha de devolución no puede ser anterior a la de inicio.',
    },
  ],
}
```

## Arquitectura

El motor de formularios es la pieza que lee la definición de cada versión, pinta el formulario, aplica su lógica, valida las respuestas y produce sus salidas. Es **independiente de cualquier aplicación y reutilizable** (M-03, M-09): se desarrolla como una librería en un repositorio propio (paquetes `hugf/form-engine` en Composer y `@hugf/form-engine` en npm, espacio de nombres `Hugf\FormEngine`; repositorio `davidlopeztSalud/form-engine`, provisional hasta pasarlo a una organización; M-23, M-24),  con su parte de servidor (PHP) y su parte de pantalla (TypeScript), que no conoce las tablas, los roles ni las pantallas de ninguna aplicación. Se comunica con la aplicación solo a través de interfaces: adaptadores y hooks.

Principios (M-01):

- **Minimalista:** un juego pequeño y cerrado de piezas, suficiente para los formularios actuales.
- **Extensible:** cada pieza nueva (un tipo de pregunta, un adaptador, una regla, un hook) se añade como una clase más, sin tocar las existentes ni las versiones ya publicadas.
- **Declarativo:** la definición del formulario dice *qué* piezas usa y con qué parámetros; nunca contiene código.

**Piezas del motor:**

| Pieza | Para qué sirve |
|-------|----------------|
| Tipos de pregunta | Cada tipo (M-05) es una clase en el servidor y un componente en pantalla: cómo se pinta, cómo se valida, cómo se normaliza, cómo sale en las exportaciones y en las estadísticas |
| Expresiones | Un lenguaje pequeño y cerrado de condiciones (`eq`, `neq`, `in`, `contains`, `empty`, `gt`, `lt`…, contra un valor fijo o contra otra respuesta, combinadas con `all`, `any` y `not`; especificado en *Garantías del motor*) que usan las preguntas condicionales, las validaciones y las condiciones de los pasos |
| Reglas de validación | Validaciones entre preguntas (p. ej. una fecha no anterior a otra), escritas en la definición con las expresiones |
| Adaptadores de entrada | Traen datos al formulario: datos del usuario, catálogos y sus vínculos, respuestas de otro envío y valores calculados (M-04) |
| Adaptadores de salida | Llevan datos fuera: a otro envío, a los avisos (sin datos personales), a las exportaciones y estadísticas, y altas en catálogos al dar un paso (M-04) |
| Hooks | Comportamiento añadido en cualquier punto del motor (al leer, validar, filtrar, calcular, guardar, enviar o dar un paso), para observar, modificar o vetar, de forma global, para un formulario o para un componente (M-08, M-10) |

**Registro de piezas (M-07).** Todas las piezas se dan de alta en un registro interno del motor, con su nombre y su versión. El motor solo usa lo registrado. Al publicar una versión de formulario se comprueba que todo lo que nombra su definición (tipos, adaptadores, reglas, hooks) existe en el registro, y si no, no se publica.

**Registro de actividad (M-07).** El motor anota, mediante la interfaz `ActivityLog` que implementa la aplicación, lo que hace en cada envío: qué adaptadores y hooks ejecutó, qué validaciones fallaron y con qué resultado, sin datos personales. Sirve para investigar una incidencia.

**Adaptadores y hooks (orientación a objetos).** Cada adaptador cumple una interfaz común (`InputAdapter` o `OutputAdapter`) y cada hook la interfaz `Hook`. Cada aplicación aporta sus propios adaptadores (por ejemplo, uno que lee los datos del usuario de sus tablas, o uno que da de alta una opción en su catálogo), sin cambiar el motor.

```mermaid
flowchart LR
    DEF["Definición de la versión<br>(JSON5, formato versionado)"]
    subgraph MOTOR["Motor de formularios (paquete independiente)"]
        REG["Registro de piezas"]
        TIPOS["Tipos de pregunta"]
        EXP["Expresiones y reglas"]
        HOOKS["Hooks"]
        ACT["Registro de actividad"]
    end
    ENT["Adaptadores de entrada<br>usuario · catálogos · otro envío · calculados"]
    SAL["Adaptadores de salida<br>otro envío · avisos · exportaciones y estadísticas · altas en catálogos"]
    APP["Aplicación anfitriona<br>envíos · circuito · permisos"]

    DEF --> MOTOR
    ENT --> MOTOR
    MOTOR --> SAL
    APP <-->|interfaces| MOTOR
    REG -.-> TIPOS & EXP & HOOKS
```

**Circuitos condicionales (M-09).** Si la aplicación tiene un circuito de pasos, cada paso puede llevar una condición escrita con las mismas expresiones. Desde un estado pueden salir varios pasos con la misma acción y distinto responsable, cada uno con su condición (p. ej. *Aprobar* por el jefe del departamento si es una compra, y por el responsable del almacén si es un préstamo). Al publicar la versión se comprueba que, para cualquier respuesta posible, a lo sumo uno de ellos se cumple.

**Versión del formato (M-02).** Cada definición indica con qué versión del formato está escrita (`format: 1`). El motor conserva la lectura de todos los formatos que ha tenido, así que una versión publicada nunca se reescribe para adaptarla a un formato nuevo.

**Estructura interna del motor.** Cada pieza es una interfaz; el motor solo trabaja con interfaces y con lo que está dado de alta en el registro de piezas. Cada aplicación aporta sus implementaciones concretas (abajo, unos ejemplos). Los nombres de clases y métodos van en inglés, como todo el código (M-25).

```mermaid
classDiagram
    direction TB
    class FormEngine {
        +load(definition, context)
        +evaluate(answers)
        +validate(answers) ValidationErrors
        +options(version, questionKey, answers) Option[]
        +dispatch(event, submission)
    }
    class DefinitionReader {
        +read(json) FormDefinition
        +supportedFormats() int[]
    }
    class PieceRegistry {
        +register(piece)
        +get(name, version)
        +check(definition) ValidationErrors
    }
    class ExpressionEvaluator {
        +evaluate(expression, answers) bool
    }
    class ActivityLog {
        <<interface>>
        +record(event, piece, result)
    }
    class QuestionType {
        <<interface>>
        +validate(value, question)
        +normalize(value)
        +exportColumns(question)
        +statistics(question)
    }
    class Rule {
        <<interface>>
        +check(answers) ValidationError
    }
    class InputAdapter {
        <<interface>>
        +fetch(parameters, context) mixed
    }
    class OutputAdapter {
        <<interface>>
        +handle(parameters, submission)
    }
    class Hook {
        <<interface>>
        +scope() HookScope
        +kind() HookKind
        +priority() int
        +handle(Event) Event
    }

    FormEngine --> DefinitionReader : uses
    FormEngine --> PieceRegistry : queries
    FormEngine --> ExpressionEvaluator : uses
    FormEngine --> ActivityLog : records
    PieceRegistry o-- QuestionType
    PieceRegistry o-- Rule
    PieceRegistry o-- InputAdapter
    PieceRegistry o-- OutputAdapter
    PieceRegistry o-- Hook
    Rule --> ExpressionEvaluator : uses

    class UserDataInput
    class CatalogInput
    class LinkedSubmissionInput
    class CalculatedInput
    class CatalogEntryOutput
    class NotificationOutput
    class ExportOutput
    class LinkedSubmissionOutput
    class DatabaseActivityLog
    InputAdapter <|.. UserDataInput
    InputAdapter <|.. CatalogInput
    InputAdapter <|.. LinkedSubmissionInput
    InputAdapter <|.. CalculatedInput
    OutputAdapter <|.. CatalogEntryOutput
    OutputAdapter <|.. NotificationOutput
    OutputAdapter <|.. ExportOutput
    OutputAdapter <|.. LinkedSubmissionOutput
    ActivityLog <|.. DatabaseActivityLog
```

Las nueve clases de abajo son ejemplos de lo que puede aportar una aplicación; no forman parte del motor: `UserDataInput` (datos del usuario), `CatalogInput` (catálogos y sus vínculos), `LinkedSubmissionInput` (respuestas de otro envío), `CalculatedInput` (valores calculados), `CatalogEntryOutput` (alta de una opción en un catálogo), `NotificationOutput` (datos de los avisos), `ExportOutput` (exportaciones y estadísticas), `LinkedSubmissionOutput` (datos a otro envío) y `DatabaseActivityLog` (guarda la actividad en una tabla de la aplicación).

Los tipos de pregunta tienen además su componente de pantalla en TypeScript (cómo se pinta cada uno). El motor de pantalla y el del servidor leen la misma definición y usan el mismo evaluador de expresiones, para que lo que avisa la pantalla y lo que comprueba el servidor coincida; la comprobación que cuenta es la del servidor.

**Componentes internos del motor.** El paquete se organiza en componentes con una sola responsabilidad cada uno. La aplicación solo ve la fachada; todo lo demás es interno. La parte de servidor y la de pantalla comparten la definición y el evaluador de expresiones.

```mermaid
flowchart TB
    APP["Aplicación anfitriona"]

    subgraph MOTOR["Motor de formularios (paquete independiente)"]
        direction TB
        FACH["FormEngine (fachada)<br>load, evaluate, validate,<br>options, check, dispatch"]

        subgraph DEF["Definición"]
            direction LR
            LECT["DefinitionReader<br>un lector por versión del formato"]
            COMP["PublicationChecker<br>esquema, claves, piezas,<br>circuito y condiciones"]
        end

        subgraph LOG["Lógica"]
            direction LR
            DEP["DependencyGraph<br>visibles, obligatorias,<br>filtros y cálculos"]
            VAL["Validator<br>tipos, obligatorias y reglas"]
            EXPR["ExpressionEvaluator"]
        end

        subgraph PIEZ["Piezas"]
            direction LR
            REG["PieceRegistry"]
            TIP["QuestionType"]
            REGL["Rule"]
        end

        subgraph IO["Entradas y salidas"]
            direction LR
            GENT["InputManager<br>precarga, opciones y cálculos"]
            GSAL["OutputManager"]
        end

        BUS["EventDispatcher<br>eventos «antes» y «después» de todos los componentes<br>hooks: observar, filtrar o vetar"]
        ACT["ActivityRecorder"]
    end

    subgraph PUERTOS["Puertos que implementa la aplicación"]
        direction LR
        PE["InputAdapter<br>lee datos (p. ej. de la base de datos)"]
        PS["OutputAdapter<br>escribe datos"]
        PH["Hook"]
        PA["ActivityLog"]
    end

    subgraph PANT["Parte de pantalla (TypeScript)"]
        direction LR
        REND["FormRenderer"]
        CTIP["Un componente React<br>por tipo de pregunta"]
        EXPRW["ExpressionEvaluator<br>el mismo que el servidor"]
    end

    APP -->|llama| FACH
    FACH --> DEF
    FACH --> LOG
    FACH --> IO
    LOG --> PIEZ
    GENT --> DEP
    DEF & LOG & PIEZ & IO -.->|emiten eventos| BUS
    BUS -->|interfaz| PH
    GENT -->|interfaz| PE
    GSAL -->|interfaz| PS
    ACT -->|interfaz| PA
    BUS --> ACT
    APP -.->|implementa| PUERTOS
    APP -.->|usa en pantalla| PANT
    REND --> CTIP
    REND --> EXPRW
```

| Componente | Clase | Responsabilidad |
|------------|-------|-----------------|
| Fachada | `FormEngine` | Única puerta de entrada del motor; la aplicación no usa ningún otro componente directamente |
| Lector de la definición | `DefinitionReader` | Convierte el JSON en una definición interna; un lector por versión del formato (M-02) |
| Comprobador al publicar | `PublicationChecker` | Esquema, claves únicas, piezas registradas, estados finales y condiciones que no se solapan |
| Grafo de dependencias | `DependencyGraph` | Qué preguntas dependen de cuáles: recalcula solo lo necesario y detecta dependencias circulares |
| Evaluador de expresiones | `ExpressionEvaluator` | Resuelve las condiciones; el mismo en servidor y en pantalla |
| Validador | `Validator` | Validaciones de cada tipo, obligatorias y reglas entre preguntas |
| Registro de piezas | `PieceRegistry` | Tipos, reglas, adaptadores y hooks disponibles, con su versión (M-07) |
| Gestor de entradas | `InputManager` | Llama a los adaptadores de entrada para precargar valores y obtener las opciones de los desplegables, y hace los cálculos, en el orden del grafo |
| Gestor de salidas | `OutputManager` | Llama a los adaptadores de salida de cada evento o paso |
| Gestor de eventos | `EventDispatcher` | Recibe los eventos «antes» y «después» de todos los componentes y ejecuta los hooks activos según su alcance, su clase y su prioridad (M-08, M-10) |
| Registro de actividad | `ActivityRecorder` | Anota lo que hace el motor mediante la interfaz `ActivityLog`, que implementa la aplicación |
| Pantalla | `FormRenderer` | Pinta el formulario a partir de la misma definición, con un componente por tipo |

**Diagrama UML de las preguntas.** Cómo se estructura una definición y cómo se relacionan los tipos de pregunta. Cada tipo hereda de `Question`; las condiciones siguen el patrón *Composite* (una expresión compuesta contiene otras), y la tabla reutiliza los demás tipos como columnas.

```mermaid
classDiagram
    direction TB
    class FormDefinition {
        +int format
        +Section[] sections
        +Rule[] rules
        +AttachmentLimits attachments
        +OutputConfig[] outputs
        +HookConfig[] hooks
    }
    class Section {
        +string title
        +string help
        +Expression visibleIf
        +Element[] elements
    }
    class Element {
        <<abstract>>
        +Expression visibleIf
        +isVisible(answers) bool
    }
    class InfoText {
        +string text
    }
    class Question {
        <<abstract>>
        +string key
        +string label
        +bool required
        +Expression requiredIf
        +bool personal
        +bool searchable
        +InputConfig input
        +validate(value) ValidationError
        +normalize(value)
        +exportColumns()
        +statistics()
    }
    class ShortTextQuestion {
        +int maxLength
    }
    class LongTextQuestion {
        +int maxLength
    }
    class NumberQuestion {
        +num min
        +num max
        +int decimals
    }
    class DateQuestion
    class YesNoQuestion
    class ChoiceQuestion {
        +bool multiple
        +string display
        +Option[] options
    }
    class Option {
        +string value
        +string label
    }
    class CatalogQuestion {
        +string catalog
        +bool multiple
        +string[] dependsOn
        +bool uniqueInCatalog
    }
    class TableQuestion {
        +Question[] columns
        +int minRows
        +int maxRows
    }
    class FileQuestion {
        +int maxFiles
        +int maxMb
        +string[] types
    }
    class Expression {
        <<abstract>>
        +evaluate(answers) bool
    }
    class CompositeExpression {
        +string mode
        +Expression[] parts
    }
    class Comparison {
        +string question
        +string op
        +value
    }
    class Rule {
        +Expression when
        +Expression requires
        +string message
        +check(answers) ValidationError
    }
    class InputConfig {
        +string adapter
        +parameters
    }
    class OutputConfig {
        +string event
        +string adapter
        +parameters
    }
    class HookConfig {
        +string event
        +string hook
        +parameters
    }

    FormDefinition *-- Section
    FormDefinition *-- Rule
    FormDefinition *-- OutputConfig
    FormDefinition *-- HookConfig
    Section *-- Element
    Element <|-- InfoText
    Element <|-- Question
    Question <|-- ShortTextQuestion
    Question <|-- LongTextQuestion
    Question <|-- NumberQuestion
    Question <|-- DateQuestion
    Question <|-- YesNoQuestion
    Question <|-- ChoiceQuestion
    Question <|-- CatalogQuestion
    Question <|-- TableQuestion
    Question <|-- FileQuestion
    ChoiceQuestion *-- Option
    TableQuestion o-- Question : columns
    Question --> InputConfig
    Element --> Expression : visibleIf
    Rule --> Expression
    Expression <|-- CompositeExpression
    Expression <|-- Comparison
    CompositeExpression o-- Expression : parts
```

Todo va en inglés, como el código: las clases, los métodos y los atributos, que son las claves de la definición (M-25). `CompositeExpression.mode` es `all` o `any`, y `Comparison.value` es un valor fijo u otra pregunta.

Añadir un tipo de pregunta nuevo es añadir una subclase de `Question` (y su componente de pantalla) y darla de alta en el registro de piezas; las demás clases no cambian.

**Validación (M-05, M-17, M-31).** El validador (`Validator` en PHP, `validateForm` en TypeScript) aplica las mismas reglas en el servidor y en la pantalla, y las dos partes pasan los mismos casos de `spec/validation`:

1. Calcula qué preguntas se ven y cuáles son obligatorias. Las ocultas no se validan y cuentan como vacías.
2. Recorre las preguntas visibles en el orden de la definición. Una respuesta vacía (no existe, `null`, texto vacío o lista vacía) solo da error `REQUIRED` si la pregunta es obligatoria y se está enviando. Una respuesta con valor se comprueba con su tipo de pregunta.
3. Al enviar, comprueba las reglas en su orden: si se cumple `when` (o no lo hay) y no se cumple `requires`, da un error `RULE` con el `message` de la regla, en la primera pregunta que cita `requires`, y con el parámetro `rule` (su posición).

Al **guardar un borrador** solo se aplica el punto 2, sin exigir las obligatorias: se comprueba el tipo de lo que hay. Los errores salen en el orden de la definición y después los de las reglas.

| Tipo | Respuesta | Comprobaciones (código de error) |
|------|-----------|----------------------------------|
| `short_text`, `long_text` | Texto | `maxLength` en caracteres, no en bytes (`LENGTH`) |
| `number` | Número, nunca texto | `decimals` (`INVALID_TYPE`), `min` y `max` (`OUT_OF_RANGE`) |
| `date` | Texto `aaaa-mm-dd` | Fecha de calendario válida (`INVALID_TYPE`) |
| `yes_no` | `true` o `false` | — |
| `choice` | Un valor, o una lista con `multiple` | Que sea una de sus `options` y sin repetir (`INVALID_OPTION`) |
| `catalog` | Identificador (texto o entero), o lista | Sin repetir y, al enviar, entre las opciones del adaptador `catalog` (`INVALID_OPTION`; ver *Opciones de los desplegables*) |
| `table` | Lista de filas | `minRows` y `maxRows` (`OUT_OF_RANGE`); cada celda con el tipo de su columna, ruta `clave[fila].columna` desde 0 |
| `file` | Lista de `{ name, size, type }` | `maxFiles`, `maxMb` y `types`, o los de la configuración (`INVALID_ATTACHMENT`, ruta `clave[n]`) |

Una respuesta con una forma que no corresponde al tipo da `INVALID_TYPE`. Los mensajes salen de un catálogo común en español (`spec/messages/es.json`), con marcadores `{parametro}` que se sustituyen por los parámetros del error; las dos partes comprueban que su catálogo es igual al común. Un tipo de pregunta propio puede usar sus propios códigos y mensajes (ver `examples/`).

**Puntos de extensión y hooks (M-08, M-10).** Los hooks no se limitan a unos pocos momentos del envío: **cada componente del motor emite un evento antes y otro después de cada operación**, y en cualquiera de ellos se puede enganchar un hook. Así se puede añadir comportamiento al validar, al filtrar las opciones de un desplegable, al calcular un valor o al leer una definición, sin tocar el motor.

| Componente | Puntos de extensión (antes y después de…) |
|------------|-------------------------------------------|
| `DefinitionReader` | leer una definición |
| `PublicationChecker` | comprobar una versión antes de publicarla |
| `DependencyGraph` | decidir qué preguntas se ven y cuáles son obligatorias |
| `ExpressionEvaluator` | evaluar una condición |
| `Validator` | validar una pregunta, una regla o el envío entero |
| `QuestionType` | normalizar un valor, preparar sus columnas de exportación o sus datos de estadística |
| `InputManager` | precargar un valor, obtener las opciones de un desplegable (y filtrarlas), calcular un valor |
| `OutputManager` | ejecutar una salida |
| Ciclo del envío | abrir, guardar el borrador, enviar, cada paso del circuito (`submission.open`, `submission.save`, `submission.submit`, `transition`) |

Cada hook es de una de estas tres clases, según lo que necesite hacer:

| Clase de hook | Qué puede hacer | Ejemplo |
|---------------|-----------------|---------|
| Observador | Ver lo que pasa, sin cambiarlo | Anotar en el registro de actividad que se aplicó un filtro |
| Filtro | Modificar el dato que sale de la operación | Quitar de la lista los artículos sin existencias |
| Veto | Parar la operación con un mensaje de error | Impedir el envío si el artículo ya está prestado en esas fechas |

Cada hook declara su **alcance** (global, un formulario o un componente) y su **prioridad** (el orden en que se ejecutan varios hooks en el mismo punto). Los hooks de veto se ejecutan antes que los de filtro, y estos antes que los observadores. Un hook que falla no deja la operación a medias: si es de veto o de filtro, la operación entera se detiene con un error claro; si es observador, se anota el fallo y la operación sigue.

**Cómo se ejecutan los hooks: un decorador que aplica el motor (M-33).** Las piezas no ejecutan hooks ni saben que existen. Al registrar una pieza (un adaptador, un tipo de pregunta, una regla…), el motor la envuelve en un **decorador** que lanza los eventos y después llama a la pieza real. La pieza de la aplicación solo implementa su interfaz, así que puede heredar de lo que necesite, y no hay forma de saltarse los hooks: todo lo que pasa por el registro queda envuelto. El motor ofrece una forma de obtener la pieza original, sin envolver.

| Momento (`phase`) | Cuándo | Qué puede hacer un hook |
|-------------------|--------|-------------------------|
| `before` | Antes de llamar a la pieza | Observar, cambiar los parámetros (filtro) o parar la llamada (veto) |
| `after` | Cuando la pieza ha devuelto su resultado | Observar o cambiar el resultado (filtro) |
| `error` | Si la pieza falla | Observar el fallo |

El hook declara el evento y el momento en que actúa, por ejemplo `{ event: 'input.fetch', phase: 'after', hook: 'remove_out_of_stock' }`. En `after` y en `error`, el evento lleva también lo que ha tardado la llamada (`durationMs`), medido por el decorador.

- **Puntos intermedios.** El decorador solo ve la entrada y la salida de un método. Si una pieza quiere ofrecer un punto a mitad de su trabajo (por ejemplo, después de montar una consulta y antes de ejecutarla), lo declara al registrarse y lo emite con el emisor de eventos que recibe en su contexto. El motor ejecuta esos hooks con las mismas reglas, y la comprobación al publicar rechaza un hook enganchado a un evento que no existe.
- **Sin hooks «alrededor»** (`around`) por ahora: podrían saltarse la pieza o llamarla dos veces sin que el motor lo controle. Lo que haría falta de ellos ya lo cubren el veto y el filtro.
- **Usos típicos** de los hooks observadores: el **registro de acciones** (qué se hizo, quién y cuándo), la **depuración** (ver los parámetros y resultados de cada pieza) y la **medición de tiempos** (con `durationMs`). Un hook recibe los datos del evento, que pueden incluir respuestas: lo que guarde es responsabilidad de quien lo escribe, y las preguntas marcadas como `personal` le permiten saber qué no debe guardar en claro.

**Cómo obtiene el motor los datos de la base de datos (M-11).** El motor **no accede nunca a la base de datos**: no tiene conexión, ni modelos, ni SQL. Es lo que le permite ser independiente y reutilizable. Todo dato que necesita le llega por dos caminos:

1. **La definición** se la entrega la aplicación al llamar a `FormEngine::load()`: la lee de donde la guarde (por ejemplo, una tabla de versiones de formulario) y se la pasa como texto JSON5 o JSON.
2. **Cualquier otro dato** (datos del usuario, opciones de un catálogo filtradas por otras respuestas, respuestas de otro envío) lo pide el motor a un **adaptador de entrada** por su nombre, con unos parámetros y el contexto (las respuestas actuales, el usuario). La aplicación implementa ese adaptador con su propio acceso a datos (su ORM, consultas con parámetros…), igual que el resto de su código.

Lo mismo al revés: el motor no guarda nada. Las respuestas las guarda la aplicación, y lo que el motor produce (por ejemplo, el alta de una opción en un catálogo) lo escriben los adaptadores de salida dentro de la transacción de la aplicación.

Por ejemplo, para el desplegable de *Artículo* de la solicitud de material, que depende de *Departamento*:

```mermaid
sequenceDiagram
    actor U as Usuario
    participant W as FormRenderer
    participant C as Controlador de la aplicación
    participant M as FormEngine
    participant H as Hooks
    participant A as CatalogInput
    participant B as Base de datos de la aplicación
    U->>W: Elige Centro y Departamento
    W->>C: Pide las opciones de «item» con las respuestas actuales
    C->>M: options(version, "item", answers)
    M->>M: DependencyGraph: depende de department
    M->>H: evento «antes de obtener opciones»
    M->>A: fetch(catálogo ITEMS, vinculados al departamento)
    A->>B: Consulta con parámetros a sus tablas de catálogos
    B-->>A: Opciones activas
    A-->>M: Lista de opciones (descifradas si el catálogo lo pide)
    M->>H: evento «después de obtener opciones» (hooks de filtro)
    M-->>C: Opciones finales
    C-->>W: Lista para el desplegable
```

**Opciones de los desplegables de catálogo (M-34).** Las preguntas `catalog` piden sus opciones al adaptador de entrada registrado con el nombre `catalog`; una aplicación con varios orígenes registra uno solo, que reparte según el código del catálogo. El motor lo llama desde un único sitio, el gestor de entradas (`InputManager`), que es donde se engancharán los hooks (M-33).

| Parámetro que recibe el adaptador | Qué es |
|-----------------------------------|--------|
| `catalog` | Código del catálogo (p. ej. `ITEMS`) |
| `question` | Clave de la pregunta |
| `filters` | Una entrada `{ question, catalog, value }` por cada pregunta de su `dependsOn`: su respuesta (un valor o una lista) y su catálogo, si lo tiene |
| `values` | Solo al validar: los valores elegidos, por si el adaptador prefiere consultar solo esos |

El adaptador devuelve una lista de `{ value, label }`; si devuelve otra cosa, el motor lanza un error de programación (`InvalidAdapterResultException`).

- `FormEngine::options(pregunta, respuestas)` devuelve una lista vacía, sin llamar al adaptador, si la pregunta está oculta o si falta la respuesta de alguna pregunta de la que depende.
- **Al enviar**, el validador comprueba con el mismo adaptador que cada opción elegida está entre las que devuelve para las respuestas de las que depende; si no, `INVALID_OPTION`. Los identificadores se comparan de forma estricta (4 y «4» son distintos). Al guardar un borrador no se comprueba, igual que las reglas. Si no hay adaptador `catalog` registrado, solo se comprueba la forma del valor. En las columnas de una tabla esta comprobación no se hace.
- **En la pantalla** no hay adaptadores: pide las opciones a la API de la aplicación, que llama a `options()`. `canLoadOptions()` le dice si ya se pueden pedir y `catalogDependents()` qué desplegables hay que volver a pedir (y vaciar) cuando cambia una respuesta, también de forma indirecta (al cambiar el centro, el departamento y el artículo).
- Los casos comunes están en `spec/options`; el motor trae un adaptador en memoria (`ArrayCatalogAdapter`) para pruebas, ejemplos y catálogos pequeños y fijos.

**Entradas y cálculos (M-36).** Se separan dos cosas: **traer datos**, que hacen los adaptadores, y **calcular**, que hacen las fórmulas.

| Necesidad | Mecanismo | Dónde se calcula |
|-----------|-----------|------------------|
| Valor inicial (los datos del usuario, por ejemplo) | Precarga: `input: { adapter, parameters, overwrite }` | Servidor, al abrir |
| Cálculo con las respuestas (días entre fechas, totales, sumas de una tabla) | Fórmula: `formula: { … }` | Pantalla y servidor |
| Cálculo con datos de la aplicación o externos que no dependen de las respuestas (precios, festivos) | Precarga o datos extra de las opciones (`{ value, label, data }`), más una fórmula | Pantalla y servidor |
| Algo muy especial, pero sin datos externos | Función propia de la aplicación dentro de las fórmulas, registrada en las dos partes | Pantalla y servidor |
| Cálculo que necesita un servicio externo o una lógica que no puede estar en la pantalla | Adaptador de cálculo: `compute: { adapter, dependsOn, … }` | Servidor; la pantalla lo pide al cambiar sus dependencias |

- **Los adaptadores nunca calculan en cada pulsación:** traen los datos una vez, al abrir o con las opciones de un desplegable. El adaptador de cálculo es la excepción: la pantalla lo pide a la API de la aplicación (`FormEngine::compute()`, como `options()`) solo cuando cambia una respuesta de su `dependsOn`.
- **Las fórmulas son puras:** solo usan lo que ya tienen (respuestas, datos de la opción elegida con `{ question, data }`, columnas de una tabla y valores precargados), sin acceder a nada externo. Así la pantalla y el servidor dan exactamente lo mismo, también en el redondeo, y las credenciales de un servicio externo nunca llegan a la pantalla. Es un lenguaje pequeño y cerrado, con límites configurables y casos comunes en `spec/`, como las expresiones.
- **El servidor recalcula siempre al guardar**, y su resultado es el que cuenta.
- **Configurable en cada pregunta:**
  - `editable` (por defecto `false`): con `false`, el valor calculado se recalcula siempre y lo que envíe el usuario se ignora; con `true`, es una propuesta que el usuario puede corregir, y una vez corregida ya no se recalcula.
  - `overwrite` en la precarga (por defecto `false`): con `false`, solo rellena la pregunta si está vacía; con `true`, sustituye lo que hubiera al abrir.

**Plazos y fallos de los adaptadores (M-37).** El motor no puede cortar una llamada que ya ha empezado el código de la aplicación, pero sí controla el tiempo y lo que pasa si algo falla:

- **Plazo:** el motor da a cada adaptador un plazo en su contexto (`deadline()`), y el adaptador lo usa como tiempo máximo de sus peticiones. El plazo sale de la configuración (global `input_timeout_ms`, por adaptador `inputs.<nombre>.timeout_ms` y por pregunta en la definición, con el tope `input_timeout_max_ms`), como el de los hooks.
- **Lo que llega tarde no se usa:** si el adaptador tarda más que su plazo, el resultado se descarta y cuenta como un fallo; el registro de actividad anota la duración.
- **Reintentos:** `retries` (por defecto 1), con una espera configurable entre ellos (`input_retry_delay_ms`).
- **Qué hacer si sigue fallando** (`onError`, por defecto `block`):

| `onError` | Qué pasa |
|-----------|----------|
| `block` | No se puede enviar: error `INPUT_UNAVAILABLE` con un aviso claro para volver a intentarlo |
| `fallback` | Se usa un valor de respaldo (`fallback`): un valor fijo, una fórmula o el último valor calculado con éxito |
| `defer` | Se acepta el envío con el valor marcado como pendiente; el motor lanza un evento para que la aplicación lo calcule después |
| `manual` | El usuario puede escribir el valor, que queda marcado como introducido a mano |

- **Hooks en el momento `error`** (M-33): la aplicación puede avisar, registrar la incidencia o dejar de llamar a un servicio caído durante un tiempo (*circuit breaker*).
- **En la pantalla**, cada valor calculado por un adaptador muestra su estado (calculando, calculado, respaldo, pendiente o introducido a mano), con la opción de reintentar.

Reglas del acceso a datos:

- **Una consulta por desplegable**, nunca una por opción: el adaptador trae todas las opciones de una vez, apoyándose en los índices de las tablas de la aplicación.
- **Caché dentro de la petición:** si dos preguntas piden el mismo dato en la misma petición, el adaptador lo trae una sola vez. Al validar, si ya están en caché todas las opciones con los mismos filtros, se usan sin volver a consultar.
- **El servidor vuelve a comprobarlo al guardar:** aunque la pantalla solo ofrezca las opciones válidas, al guardar se comprueba con el mismo adaptador que la opción elegida existe, está activa y está vinculada a las respuestas de las que depende.
- **Permisos:** el adaptador consulta con el usuario del contexto, así que aplica los mismos permisos que el resto de la aplicación.
- **Datos personales:** si el catálogo va cifrado (por ejemplo, nombres de personas), el adaptador descifra los nombres antes de devolverlos y el motor nunca los guarda ni los anota en el registro de actividad.

**Ciclo de un envío dentro del motor.** Qué hace el motor en cada momento y en qué orden se ejecutan sus piezas:

```mermaid
flowchart TD
    A["Abrir el formulario"] --> B["Leer la definición<br>según su formato"]
    B --> C["Adaptadores de entrada<br>precargan y calculan"]
    C --> D["Hooks «al abrir»"]
    D --> E["El usuario rellena<br>condiciones: qué se ve y qué es obligatorio"]
    E --> F{"Guardar borrador<br>o enviar"}
    F -->|Guardar| G["Validar tipos<br>sin exigir obligatorias"]
    F -->|Enviar| H["Validar tipos, obligatorias<br>y reglas entre preguntas"]
    H --> I["Hooks «antes de enviar»"]
    G --> J["Guardar respuestas"]
    I --> J
    J --> K["Registro de actividad"]
    K --> L["Cada paso del circuito:<br>condición del paso, hooks del paso<br>y adaptadores de salida"]
    L --> K
```

## Garantías del motor

> **Provisional.** Diseño propuesto por el asistente a petición del equipo, pendiente de revisión (PM-01). Son las nueve garantías que convierten el diseño del motor en un motor de calidad profesional (M-12 a M-20).

### 1. Esquema formal de la definición (M-12)

- La forma de la definición se describe con un **JSON Schema** (versión 2020-12), un fichero por versión del formato: `format-1.schema.json`, `format-2.schema.json`…, dentro del paquete del motor. Se aplica al resultado de leer el JSON5.
- El esquema es la **única fuente** de la forma de la definición: los tipos de TypeScript se generan a partir de él, y el servidor valida con él con la librería `opis/json-schema` (M-35), que admite la versión 2020-12. El paquete de PHP lleva una copia en `php/resources`, y una prueba comprueba que es igual que la de `spec/schema`. Así no pueden discrepar.
- El esquema decide entre texto informativo y pregunta, y entre las clases de expresión, con `if/then/else` (por su `type` y por su clave), para que cada error apunte a lo que de verdad falla.
- El esquema se **compone con las piezas**: cada tipo de pregunta, regla, adaptador y hook registrado aporta el fragmento de esquema de sus propios parámetros. El esquema completo es el del formato más los de las piezas registradas.
- Se usa en tres sitios: al publicar una versión, en el comando de validación (punto 7) y en el editor del administrador técnico, que con la referencia al esquema obtiene autocompletado y avisos mientras escribe.

### 2. Especificación del lenguaje de expresiones (M-13)

- Las expresiones son objetos de la definición (nunca texto que se interprete), con esta gramática: una expresión es `{ all: [expresiones] }`, `{ any: [expresiones] }`, `{ not: expresión }` o una comparación `{ question, op, value }`, donde `value` es un valor fijo o `{ question: 'otherKey' }`.
- Operadores y tipos admitidos:

| Operador | Tipos | Significado |
|----------|-------|-------------|
| `eq`, `neq` | todos | Igual y distinto, con el valor guardado (en catálogos, el identificador) |
| `in` | todos | El valor está en una lista |
| `contains` | selección múltiple, catálogo múltiple | La respuesta incluye un valor |
| `empty` | todos | La pregunta no tiene respuesta |
| `gt`, `gte`, `lt`, `lte` | número, fecha | Mayor, mayor o igual, menor y menor o igual |

- **Respuestas vacías:** cualquier comparación con una respuesta vacía es falsa, salvo `empty`. Una pregunta oculta cuenta como vacía. Así una regla como «fecha de devolución ≥ fecha de inicio» no falla cuando no hay fechas.
- **Fechas:** se comparan como fechas (`aaaa-mm-dd`), nunca como texto. **Textos:** se comparan exactos; no hay comparaciones con mayúsculas ni tildes, para que el resultado no dependa del idioma.
- **Límites:** un máximo de niveles de anidamiento y de comparaciones por expresión (por defecto, 10 y 50; ver *Configuración*); una expresión que cita una pregunta inexistente, o compara tipos incompatibles, impide publicar.
- **Mismo resultado en servidor y pantalla:** un fichero de casos de prueba (`expression-cases.json`, con la expresión, las respuestas y el resultado esperado) se ejecuta con PHPUnit en el servidor y con Vitest en la pantalla. Si los dos evaluadores discrepan en un caso, la compilación falla.

### 3. Versiones de las piezas y compatibilidad (M-14)

- Cada pieza (tipo de pregunta, regla, adaptador, hook) se registra con **nombre y versión mayor**: `catalog@1`, `catalog_entry@1`.
- **Una pieza publicada no cambia su comportamiento.** Si hay que cambiarlo de forma que afecte a lo que valida, calcula o produce, se crea la versión siguiente (`catalog@2`) y la anterior se mantiene en el registro. Los cambios que no alteran el resultado (rendimiento, mensajes) no cambian la versión.
- **Al publicar, la versión del formulario fija las versiones de las piezas** que usa, y la aplicación las guarda junto a la versión (por ejemplo, `{ "catalog": 1, "date": 1, "catalog_entry": 1 }`). Los envíos de esa versión se validan y se muestran siempre con esas piezas, aunque existan versiones posteriores.
- No se puede retirar del registro una versión de pieza que use alguna versión de formulario publicada o retirada; el inventario del registro de piezas (punto 7) dice qué versiones de pieza usa cada formulario.

### 4. Garantías de los hooks y las salidas (M-15)

- **Solo en código:** los hooks son clases del código, registradas en el registro de piezas; nunca se guarda código en la base de datos.
- **Tiempo máximo:** cada hook tiene un tiempo máximo (por defecto, 2 segundos; ver *Configuración*). Si lo supera, se trata como un fallo.
- **Sin bucles:** un hook no puede volver a lanzar el evento que lo ha llamado, y los eventos anidados tienen una profundidad máxima (por defecto, 3; ver *Configuración*). Se comprueba al ejecutar y queda anotado en el registro de actividad.
- **Fallos:** un hook de veto o de filtro que falla detiene la operación con un error (la transacción se deshace); un observador que falla se anota y la operación sigue.
- **Salidas repetibles sin duplicar:** cada ejecución de una salida tiene una clave única (envío, paso y número de la salida), que la aplicación guarda. Si la misma salida se vuelve a ejecutar (por ejemplo, tras un reintento), se detecta y no se repite: una opción no se da de alta dos veces en el catálogo.
- **Todo en la transacción:** las salidas que escriben en la base de datos lo hacen dentro de la transacción del paso; las que salen fuera de la aplicación (el correo) no se envían directamente, sino que se dejan en una cola de la aplicación dentro de la misma transacción, y un proceso aparte las envía después. Si el paso falla, no queda nada a medias.

### 5. Concurrencia (M-16)

La concurrencia es responsabilidad de la aplicación anfitriona, que es quien guarda los envíos; el motor no guarda nada (M-11). Lo que se describe aquí es lo que debe hacer la aplicación:

- Cada envío tiene un número de versión, que sube cada vez que se guarda o cambia de estado.
- **Pasos del circuito:** la aplicación bloquea la fila del envío dentro de la transacción (por ejemplo, `SELECT … FOR UPDATE`) y vuelve a comprobar el estado y los permisos. Si dos personas pulsan *Aprobar* a la vez, la segunda recibe un error `CONFLICT` (409): «Otra persona ha actuado sobre este envío. Vuelva a cargarlo».
- **Borradores:** al guardar, la pantalla envía la versión que tenía cargada; si no coincide con la de la base de datos (por ejemplo, el borrador está abierto en dos pestañas), no se sobrescribe y se avisa con el mismo error 409.

### 6. Modelo de errores común (M-17)

- Todo error del motor es un `ValidationError` con: `code` (fijo, en mayúsculas), `path` (la pregunta a la que se refiere, también dentro de tablas: `items[2].quantity`), `message` (en español, para el usuario) y `parameters` (por ejemplo, el mínimo permitido).
- Códigos iniciales: `REQUIRED`, `INVALID_TYPE`, `OUT_OF_RANGE`, `LENGTH`, `INVALID_OPTION`, `RULE`, `VETO`, `INVALID_ATTACHMENT`, `INVALID_DEFINITION` y `CONFLICT`. Cada tipo de pregunta o pieza nueva puede añadir los suyos.
- Los mensajes salen de un catálogo de textos del motor; una regla puede llevar su propio `message`.
- La aplicación devuelve los errores siempre con la misma forma y en este orden de comprobación: permisos (403), estado o conflicto (409) y datos (422). La pantalla muestra cada error junto a su pregunta usando el `path`, y el registro de actividad guarda el código y la ruta, nunca el valor.

### 7. Herramientas para definir formularios (M-18)

El motor ofrece las funciones (`check`, comparación de versiones, inventario del registro de piezas) y cada aplicación las expone a quien define los formularios. Por ejemplo, una aplicación sin editor de formularios puede ofrecerlas como comandos de consola:

| Comando | Qué hace |
|---------|----------|
| `validar {versión}` | Comprueba la versión en preparación contra el esquema, el registro de piezas, las expresiones y el circuito, sin publicarla |
| `probar {versión} {respuestas.json5}` | Ejecuta la validación y las condiciones sobre unas respuestas de ejemplo y muestra qué preguntas se ven y qué errores salen |
| `diferencias {versión} {versión}` | Muestra qué preguntas, reglas, pasos y piezas cambian entre dos versiones |
| `piezas` | Lista las piezas registradas, sus versiones y qué formularios las usan |

**Comprobación al publicar (M-35).** `FormEngine::check(definición)` no necesita cargarla. Devuelve un `CheckResult` con un error `INVALID_DEFINITION` por cada fallo, con la ruta donde está (p. ej. `sections[1].elements[2].dependsOn[0]`) y un mensaje del catálogo común. Comprueba en tres pasos, cada uno solo si el anterior no tiene errores:

1. **Lectura:** que sea JSON5 y de un formato admitido.
2. **Esquema:** que cumpla `format-1.schema.json`. Los errores de la librería se traducen a mensajes en español («Falta «label».», «La propiedad «extra» no está admitida.»…).
3. **Significado**, lo que el esquema no puede saber:
   - claves repetidas (también entre las columnas de una tabla);
   - tipos de pregunta, adaptadores (`catalog`, `input`, salidas) y hooks registrados;
   - preguntas citadas en las condiciones, las reglas y `dependsOn` que existen;
   - operadores compatibles con el tipo (`gt`, `gte`, `lt` y `lte` solo con números y fechas; `contains` solo con selección o catálogo múltiple);
   - expresiones dentro de los límites de la configuración;
   - valores de opción repetidos;
   - columnas de tabla con `visibleIf`, `requiredIf` o `dependsOn`, que no admiten;
   - dependencias en círculo.

Si no hay errores, el resultado trae las **versiones de las piezas** que usa la definición, por clase de pieza (por ejemplo `{ question_type: { catalog: 1, date: 1 }, input: { catalog: 1 } }`), para que la aplicación las guarde con la versión publicada (M-14). Los eventos de los hooks se comprobarán cuando se construyan los hooks, y la comprobación de los circuitos, cuando se construyan los pasos. Los casos comunes están en `spec/check`.

Además, la **vista previa**: quien define el formulario puede abrir una versión en preparación y rellenarla sin guardar, para ver cómo queda. Publicar sigue haciendo la misma comprobación que `validar`, así que una versión que no la pasa no se puede publicar.

### 8. Pruebas propias del motor (M-19)

- **Unitarias** de cada pieza: cada tipo de pregunta, regla, operador y componente interno.
- **De conformidad del lenguaje de expresiones:** los casos de `expression-cases.json` (punto 2), en servidor y en pantalla.
- **De contrato:** clases de prueba base (`InputAdapterContractTest`, `OutputAdapterContractTest`, `HookContractTest`) que cualquier adaptador o hook nuevo debe pasar: que respeta la interfaz, que no escribe fuera de su transacción, que una salida repetida no duplica nada y que no deja datos personales en el registro de actividad.
- **Con definiciones de ejemplo:** las definiciones genéricas de `spec/definitions`, con respuestas de ejemplo y los resultados esperados (preguntas visibles, obligatorias, errores y huella). Las pruebas recorren todos los ficheros de `spec/`: un ejemplo nuevo queda probado con solo añadirlo.
- **De integración** (`php/tests/Integration`, `ts/tests/integration.test.ts`): el motor entero a través de su API pública, como lo usa una aplicación, con cada definición de ejemplo.
- **De los ejemplos de uso** (`examples/`): cada ejemplo se ejecuta en las pruebas y se comprueba lo que escribe, así que un ejemplo nunca se queda desfasado (M-32).
- **Mapa de pruebas** (`docs/pruebas.md`): para cada parte de este diseño, qué pruebas la comprueban y qué falta por construir. Ninguna versión nueva del motor puede cambiar esos resultados; si cambia uno, es que se ha roto la compatibilidad (punto 3).
- **De arquitectura:** el paquete del motor no puede usar ninguna clase de la aplicación, y la aplicación solo puede usar del motor `FormEngine` y las interfaces de sus puertos.
- Los adaptadores y hooks de cada aplicación se prueban en esa aplicación, contra su base de datos real, usando las pruebas de contrato del motor.

### 9. Documentación del paquete (M-20)

- `README` del paquete con qué es, cómo se instala y cómo se usa la fachada.
- Guías paso a paso: crear un tipo de pregunta (clase del servidor, componente de pantalla, fragmento de esquema y pruebas), crear un adaptador de entrada o de salida, y crear un hook.
- Referencia generada del esquema de la definición y del lenguaje de expresiones.
- `CHANGELOG.md` propio del paquete, con versiones SemVer, y decisiones técnicas del motor en ADR.

### Configuración: ningún límite fijado en el código (M-21)

Ningún límite ni umbral del motor está escrito en el código. Todos son **parámetros de configuración con un valor por defecto**:

| Parámetro | Por defecto | Qué controla |
|-----------|-------------|--------------|
| `hook_timeout_ms` | 2000 | Tiempo máximo de un hook que no tiene uno propio |
| `hook_timeout_max_ms` | 30000 | Tope que ningún hook puede superar |
| `hooks.<nombre>.timeout_ms` | — | Tiempo máximo de un hook concreto |
| `max_event_depth` | 3 | Profundidad máxima de eventos anidados |
| `max_expression_depth` | 10 | Niveles de anidamiento de una expresión |
| `max_expression_comparisons` | 50 | Comparaciones por expresión |
| `input_timeout_ms` | 5000 | Plazo de un adaptador de entrada que no tiene uno propio (M-37) |
| `input_timeout_max_ms` | 30000 | Tope que ningún plazo de un adaptador puede superar |
| `inputs.<nombre>.timeout_ms` | — | Plazo de un adaptador concreto |
| `input_retry_delay_ms` | 200 | Espera entre reintentos de un adaptador |
| `attachments.max_files` | 5 | Archivos adjuntos por envío, si el formulario no dice otra cosa |
| `attachments.max_mb` | 10 | Tamaño máximo de cada adjunto, si el formulario no dice otra cosa |
| `attachments.types` | PDF e imágenes | Tipos admitidos, si el formulario no dice otra cosa |

- **Cómo llega la configuración al motor:** el motor no lee ficheros ni la base de datos (M-11); recibe un objeto de configuración (`EngineConfig`) al crearse. La aplicación lo construye a partir de su propia configuración, de modo que los valores se puedan cambiar en el servidor sin tocar el código (por ejemplo, con una variable de entorno `FORM_ENGINE_HOOK_TIMEOUT_MS=3000`).
- **Tiempo de cada hook por separado:** el tiempo global no limita a todos por igual; solo se aplica al hook que no tiene uno propio. Cada hook tiene su tiempo máximo, que se decide por este orden de prioridad (gana el primero que exista):
  1. el que indica la definición del formulario al activar el hook (`timeoutMs` en su entrada de `hooks`), para ese formulario;
  2. el que fija la configuración para ese hook por su nombre (`hooks.<nombre>.timeout_ms`);
  3. el que declara el propio hook al registrarse (por ejemplo, uno que consulta un servicio lento declara 10 s);
  4. el valor global por defecto (`hook_timeout_ms`).

  Hay además un tope absoluto configurable (`hook_timeout_max_ms`, por defecto 30 s) que ningún hook puede superar, para que un error de configuración no deje una petición esperando indefinidamente.
- **Otros ajustes finos:** cada formulario fija sus límites de adjuntos en su definición (M-06). La configuración general solo da los valores por defecto.
- **Comprobación:** al arrancar, el motor valida la configuración (valores positivos y dentro de un máximo razonable) y, si algo no es válido, no arranca y dice qué parámetro falla.
- Cualquier límite nuevo que se añada al motor sigue la misma regla: parámetro con valor por defecto, nunca una constante en el código.

### Construcción por fases

Siguiendo el criterio de motor minimalista (M-01), el motor no se construye entero de una vez:

1. **Núcleo:** lector del formato 1, esquema, expresiones, grafo de dependencias, validador, registro de piezas y los tipos de pregunta que necesiten los primeros formularios, con sus pruebas, el modelo de errores y las funciones de validación.
2. **Extensión:** hooks con sus tres clases, registro de actividad, vista previa y comando de diferencias.
3. **A demanda:** los tipos de pregunta, adaptadores y hooks que no use ningún formulario se construyen cuando un formulario los necesite, siguiendo las guías del punto 9.

