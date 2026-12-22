<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Definition;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\Hook;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Contracts\OutputAdapter;
use Hugf\FormEngine\Contracts\QuestionType;
use Hugf\FormEngine\Exceptions\DependencyCycleException;
use Hugf\FormEngine\Exceptions\ExpressionLimitException;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\Input\InputManager;
use Hugf\FormEngine\Logic\DependencyGraph;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\Messages;
use Hugf\FormEngine\Validation\ValidationError;
use Opis\JsonSchema\Errors\ValidationError as SchemaError;
use Opis\JsonSchema\Validator as SchemaValidator;

/**
 * Comprobador al publicar (M-12, M-18, M-35): dice si una definición se puede
 * publicar, con un error `INVALID_DEFINITION` por cada fallo y la ruta donde
 * está (p. ej. `sections[1].elements[2].dependsOn[0]`). Se comprueba en tres
 * pasos, y cada uno solo si el anterior no tiene errores:
 *
 * 1. Que se pueda leer (JSON5 y un formato admitido).
 * 2. Que cumpla el esquema del formato, con la librería opis/json-schema. El
 *    esquema es la única fuente de la forma de la definición; su copia en
 *    `php/resources` es igual a `spec/schema` (lo comprueba una prueba).
 * 3. Lo que el esquema no puede saber: claves repetidas, piezas registradas,
 *    preguntas citadas que existen, operadores compatibles con el tipo,
 *    límites de las expresiones, opciones repetidas, propiedades no admitidas
 *    en las columnas de una tabla y dependencias en círculo.
 *
 * Si no hay errores, devuelve también las versiones de las piezas que usa.
 */
final class PublicationChecker
{
    private const SCHEMA_FILE = __DIR__ . '/../../resources/format-1.schema.json';

    /** Nombres en español de los tipos de JSON, para los mensajes. */
    private const JSON_TYPES = [
        'string' => 'texto', 'number' => 'número', 'integer' => 'número entero', 'boolean' => 'verdadero o falso',
        'object' => 'objeto', 'array' => 'lista', 'null' => 'nulo',
    ];

    /** Operadores que solo comparan números o fechas. */
    private const ORDER_OPERATORS = ['gt', 'gte', 'lt', 'lte'];

    /** @var list<ValidationError> */
    private array $errors = [];

    /** @var array<string, string> Clave => tipo de las preguntas de primer nivel */
    private array $types = [];

    /** @var array<string, array<string, mixed>> Clave => pregunta de primer nivel */
    private array $questions = [];

    /** @var array<string, array<string, int>> */
    private array $pieces = [];

    private readonly ExpressionEvaluator $expressions;

    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly DefinitionReader $reader = new DefinitionReader(),
    ) {
        $this->expressions = new ExpressionEvaluator($config);
    }

    public function check(string $source): CheckResult
    {
        $this->errors = [];
        $this->types = [];
        $this->questions = [];
        $this->pieces = [];

        try {
            $definition = $this->reader->read($source);
        } catch (InvalidDefinitionException $e) {
            return new CheckResult([$this->error('', 'definition_unreadable', ['reason' => $e->getMessage()])], []);
        }

        $this->checkSchema($source);
        if ($this->errors === []) {
            $this->checkMeaning($definition);
        }

        return new CheckResult($this->errors, $this->errors === [] ? $this->sortedPieces() : []);
    }

    private function checkSchema(string $source): void
    {
        // Leída como objetos, para no confundir un objeto vacío ({}) con una lista vacía ([]).
        $data = json5_decode($source, false);
        $schema = json_decode((string) file_get_contents(self::SCHEMA_FILE), false, 512, JSON_THROW_ON_ERROR);
        $validator = new SchemaValidator();
        $validator->setMaxErrors(PHP_INT_MAX);
        $validator->setStopAtFirstError(false);

        $error = $validator->validate($data, $schema)->error();
        if ($error === null) {
            return;
        }
        $seen = [];
        foreach (self::leaves($error) as $leaf) {
            $converted = $this->schemaError($leaf);
            $id = $converted->path . ' ' . $converted->message;
            if (!isset($seen[$id])) {
                $seen[$id] = true;
                $this->errors[] = $converted;
            }
        }
    }

    /** @return list<SchemaError> Errores sin errores dentro, en orden */
    private static function leaves(SchemaError $error): array
    {
        if ($error->subErrors() === []) {
            return [$error];
        }

        return array_merge(...array_map(self::leaves(...), $error->subErrors()));
    }

    private function schemaError(SchemaError $error): ValidationError
    {
        $path = self::path($error->data()->fullPath());
        $args = $error->args();
        $first = static fn (string $name): string => (string) (((array) ($args[$name] ?? []))[0] ?? '');

        return match ($error->keyword()) {
            'required' => $this->error(self::join($path, $first('missing')), 'schema_required', ['property' => $first('missing')]),
            'additionalProperties' => $this->error(self::join($path, $first('properties')), 'schema_property', ['property' => $first('properties')]),
            'type' => $this->error($path, 'schema_type', ['type' => implode(' o ', array_map(
                static fn (string $t): string => self::JSON_TYPES[$t] ?? $t,
                (array) ($args['expected'] ?? []),
            ))]),
            'const', 'enum' => $this->error($path, 'schema_value'),
            'pattern' => $this->error($path, 'schema_pattern'),
            'minItems' => $this->error($path, 'schema_min_items', ['min' => (int) ($args['min'] ?? 0)]),
            'minLength' => $this->error($path, 'schema_min_length', ['min' => (int) ($args['min'] ?? 0)]),
            'minimum' => $this->error($path, 'schema_minimum', ['min' => $args['min'] ?? 0]),
            default => $this->error($path, 'schema_other', ['keyword' => $error->keyword()]),
        };
    }

    private function checkMeaning(FormDefinition $definition): void
    {
        foreach ($definition->questions() as $question) {
            $this->types[(string) $question['key']] ??= (string) $question['type'];
            $this->questions[(string) $question['key']] ??= $question;
        }

        $seenKeys = [];
        foreach ($definition->sections as $i => $section) {
            $this->checkExpression($section['visibleIf'] ?? null, "sections[$i].visibleIf");
            foreach ($section['elements'] as $j => $element) {
                $path = "sections[$i].elements[$j]";
                $this->checkExpression($element['visibleIf'] ?? null, "$path.visibleIf");
                if ($element['type'] === 'info_text') {
                    continue;
                }
                $this->checkQuestion($element, $path, $seenKeys, inColumn: false);
            }
        }

        foreach ($definition->rules as $k => $rule) {
            $this->checkExpression($rule['when'] ?? null, "rules[$k].when");
            $this->checkExpression($rule['requires'], "rules[$k].requires");
        }
        foreach ($definition->outputs as $k => $output) {
            $this->checkPiece(OutputAdapter::class, 'output', (string) $output['adapter'], "outputs[$k].adapter", 'unknown_adapter', 'adapter');
            $this->checkExpression($output['when'] ?? null, "outputs[$k].when");
        }
        foreach ($definition->hooks as $k => $hook) {
            $this->checkPiece(Hook::class, 'hook', (string) $hook['hook'], "hooks[$k].hook", 'unknown_hook', 'hook');
        }

        if ($this->errors === []) {
            try {
                (new DependencyGraph($definition))->evaluationOrder();
            } catch (DependencyCycleException) {
                $this->errors[] = $this->error('', 'dependency_cycle', ['questions' => implode(', ', self::cycleKeys($definition))]);
            }
        }
    }

    /**
     * @param array<string, mixed> $question
     * @param array<string, true> $seenKeys Claves ya vistas en el mismo nivel
     */
    private function checkQuestion(array $question, string $path, array &$seenKeys, bool $inColumn): void
    {
        $key = (string) $question['key'];
        if (isset($seenKeys[$key])) {
            $this->errors[] = $this->error("$path.key", 'duplicate_key', ['key' => $key]);
        }
        $seenKeys[$key] = true;

        $type = (string) $question['type'];
        $this->checkPiece(QuestionType::class, 'question_type', $type, "$path.type", 'unknown_type', 'type');

        if ($inColumn) {
            foreach (['visibleIf', 'requiredIf', 'dependsOn'] as $property) {
                if (array_key_exists($property, $question)) {
                    $this->errors[] = $this->error("$path.$property", 'unsupported_in_column', ['property' => $property]);
                }
            }
        } else {
            $this->checkExpression($question['requiredIf'] ?? null, "$path.requiredIf");
            foreach (array_values((array) ($question['dependsOn'] ?? [])) as $d => $dependency) {
                if (!isset($this->types[$dependency])) {
                    $this->errors[] = $this->error("$path.dependsOn[$d]", 'unknown_question', ['question' => (string) $dependency]);
                }
            }
        }

        if (isset($question['input']['adapter'])) {
            $this->checkPiece(InputAdapter::class, 'input', (string) $question['input']['adapter'], "$path.input.adapter", 'unknown_adapter', 'adapter');
        }
        if ($type === 'catalog') {
            $this->checkPiece(InputAdapter::class, 'input', InputManager::CATALOG_ADAPTER, "$path.catalog", 'unknown_adapter', 'adapter');
        }
        if ($type === 'choice') {
            $values = [];
            foreach (array_values((array) ($question['options'] ?? [])) as $o => $option) {
                $value = (string) ($option['value'] ?? '');
                if (isset($values[$value])) {
                    $this->errors[] = $this->error("$path.options[$o].value", 'duplicate_option_value', ['value' => $value]);
                }
                $values[$value] = true;
            }
        }
        if ($type === 'table') {
            $columnKeys = [];
            foreach (array_values((array) ($question['columns'] ?? [])) as $c => $column) {
                $this->checkQuestion($column, "$path.columns[$c]", $columnKeys, inColumn: true);
            }
        }
    }

    /**
     * Comprueba una expresión: preguntas que existen, operadores compatibles
     * con el tipo de la pregunta y límites de la configuración.
     */
    private function checkExpression(mixed $expression, string $path): void
    {
        if (!is_array($expression)) {
            return;
        }
        try {
            $this->expressions->checkLimits($expression);
        } catch (ExpressionLimitException) {
            $this->errors[] = $this->error($path, 'expression_too_complex', [
                'maxDepth' => $this->config->maxExpressionDepth,
                'maxComparisons' => $this->config->maxExpressionComparisons,
            ]);

            return;
        }
        $this->checkComparisons($expression, $path);
    }

    /** @param array<string, mixed> $expression */
    private function checkComparisons(array $expression, string $path): void
    {
        foreach (['all', 'any'] as $group) {
            if (isset($expression[$group])) {
                foreach ($expression[$group] as $n => $child) {
                    $this->checkComparisons($child, "$path.{$group}[$n]");
                }

                return;
            }
        }
        if (isset($expression['not'])) {
            $this->checkComparisons($expression['not'], "$path.not");

            return;
        }

        $key = (string) $expression['question'];
        if (!isset($this->types[$key])) {
            $this->errors[] = $this->error("$path.question", 'unknown_question', ['question' => $key]);

            return;
        }
        $value = $expression['value'] ?? null;
        if (is_array($value) && count($value) === 1 && isset($value['question']) && !isset($this->types[$value['question']])) {
            $this->errors[] = $this->error("$path.value.question", 'unknown_question', ['question' => (string) $value['question']]);
        }

        $op = (string) $expression['op'];
        $type = $this->types[$key];
        $multiple = ($this->questions[$key]['multiple'] ?? false) === true;
        $compatible = match (true) {
            in_array($op, self::ORDER_OPERATORS, true) => in_array($type, ['number', 'date'], true),
            $op === 'contains' => in_array($type, ['choice', 'catalog'], true) && $multiple,
            default => true,
        };
        if (!$compatible) {
            $this->errors[] = $this->error("$path.op", 'incompatible_operator', ['op' => $op, 'type' => $type]);
        }
    }

    /**
     * @param class-string $kindClass
     */
    private function checkPiece(string $kindClass, string $kind, string $name, string $path, string $messageKey, string $parameter): void
    {
        if (!$this->registry->has($kindClass, $name)) {
            $this->errors[] = $this->error($path, $messageKey, [$parameter => $name]);

            return;
        }
        $this->pieces[$kind][$name] = $this->registry->get($kindClass, $name)->version();
    }

    /** @return array<string, array<string, int>> */
    private function sortedPieces(): array
    {
        ksort($this->pieces);
        foreach ($this->pieces as &$names) {
            ksort($names);
        }

        return $this->pieces;
    }

    /**
     * Preguntas que forman parte de un círculo: las que quedan cuando se van
     * quitando las que ya no dependen de ninguna pendiente.
     *
     * @return list<string>
     */
    private static function cycleKeys(FormDefinition $definition): array
    {
        $graph = new DependencyGraph($definition);
        $keys = array_map(static fn (array $q): string => (string) $q['key'], $definition->questions());
        $pending = array_fill_keys($keys, true);
        do {
            $removed = false;
            foreach (array_keys($pending) as $key) {
                $dependents = array_filter(array_keys($pending), static fn (string $other): bool => in_array($key, $graph->dependenciesOf($other), true));
                $dependencies = array_intersect($graph->dependenciesOf($key), array_keys($pending));
                if ($dependencies === [] || $dependents === []) {
                    unset($pending[$key]);
                    $removed = true;
                }
            }
        } while ($removed);

        return array_values(array_filter($keys, static fn (string $k): bool => isset($pending[$k])));
    }

    /** @param list<string|int> $pointer */
    private static function path(array $pointer): string
    {
        $path = '';
        foreach ($pointer as $part) {
            $path .= is_int($part) ? "[$part]" : ($path === '' ? $part : ".$part");
        }

        return $path;
    }

    private static function join(string $path, string $property): string
    {
        return $path === '' ? $property : "$path.$property";
    }

    /** @param array<string, scalar|null> $parameters */
    private function error(string $path, string $messageKey, array $parameters = []): ValidationError
    {
        return ValidationError::of(ErrorCode::InvalidDefinition, $path, Messages::format($messageKey, $parameters), $parameters);
    }
}
