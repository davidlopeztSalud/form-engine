<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Logic;

use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Exceptions\DependencyCycleException;

/**
 * Grafo de dependencias entre las preguntas de una definición: de qué otras
 * respuestas depende cada pregunta para saber si se ve, si es obligatoria o
 * qué opciones ofrece. Da el orden en que hay que evaluarlas y detecta las
 * dependencias en círculo.
 */
final class DependencyGraph
{
    /** @var array<string, list<string>> Para cada pregunta, las preguntas de las que depende */
    private array $dependencies = [];

    /** @var list<string> Claves en el orden de la definición */
    private array $keys = [];

    public function __construct(FormDefinition $definition)
    {
        foreach ($definition->sections as $section) {
            $sectionRefs = self::references($section['visibleIf'] ?? null);
            foreach ($section['elements'] ?? [] as $element) {
                if (($element['type'] ?? null) === 'info_text' || !isset($element['key'])) {
                    continue;
                }
                $refs = array_merge(
                    $sectionRefs,
                    self::references($element['visibleIf'] ?? null),
                    self::references($element['requiredIf'] ?? null),
                    array_values(array_filter((array) ($element['dependsOn'] ?? []), 'is_string')),
                );
                $key = $element['key'];
                $this->keys[] = $key;
                $this->dependencies[$key] = array_values(array_unique(array_diff($refs, [$key])));
            }
        }
    }

    /**
     * Preguntas de las que depende una pregunta.
     *
     * @return list<string>
     */
    public function dependenciesOf(string $key): array
    {
        return $this->dependencies[$key] ?? [];
    }

    /**
     * Orden de evaluación: cada pregunta va después de las que conoce y de
     * las que depende; a igualdad, en el orden de la definición. Las
     * referencias a preguntas que no existen se ignoran (las detecta el
     * comprobador al publicar).
     *
     * @return list<string>
     *
     * @throws DependencyCycleException Si hay dependencias en círculo
     */
    public function evaluationOrder(): array
    {
        $pending = [];
        foreach ($this->keys as $key) {
            $pending[$key] = array_values(array_intersect($this->dependencies[$key], $this->keys));
        }

        $order = [];
        while ($pending !== []) {
            $ready = null;
            foreach ($pending as $key => $deps) {
                if (array_diff($deps, $order) === []) {
                    $ready = $key;
                    break;
                }
            }
            if ($ready === null) {
                throw DependencyCycleException::between(array_keys($pending));
            }
            $order[] = $ready;
            unset($pending[$ready]);
        }

        return $order;
    }

    /**
     * Claves de las preguntas que cita una expresión, también las que se
     * usan como valor de una comparación.
     *
     * @return list<string>
     */
    public static function references(mixed $expression): array
    {
        if (!is_array($expression)) {
            return [];
        }
        foreach (['all', 'any'] as $group) {
            if (isset($expression[$group]) && is_array($expression[$group])) {
                return array_merge(...array_map(self::references(...), $expression[$group]) ?: [[]]);
            }
        }
        if (array_key_exists('not', $expression)) {
            return self::references($expression['not']);
        }
        $refs = [];
        if (is_string($expression['question'] ?? null)) {
            $refs[] = $expression['question'];
        }
        $value = $expression['value'] ?? null;
        if (is_array($value) && count($value) === 1 && is_string($value['question'] ?? null)) {
            $refs[] = $value['question'];
        }

        return $refs;
    }
}
