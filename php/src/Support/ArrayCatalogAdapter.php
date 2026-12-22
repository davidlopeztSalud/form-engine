<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Support;

use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Input\InputManager;

/**
 * Adaptador `catalog` con los catálogos en memoria. Sirve para pruebas,
 * ejemplos y catálogos pequeños y fijos; una aplicación real implementa el
 * suyo con su propio acceso a datos.
 *
 * Cada opción puede llevar `links`: por cada catálogo (o, si la pregunta de
 * la que depende no es de catálogo, por la clave de esa pregunta), la lista de
 * valores con los que está vinculada. Una opción pasa un filtro si está
 * vinculada a la respuesta (o a alguna de las respuestas, si es una lista).
 * Los identificadores se comparan de forma estricta, como en el motor: 4 y
 * «4» son distintos.
 *
 * Ejemplo: `['ITEMS' => [['value' => 'P-200', 'label' => 'Proyector', 'links' => ['DEPARTMENTS' => [4]]]]]`.
 */
final class ArrayCatalogAdapter implements InputAdapter
{
    /** @param array<string, list<array{value: string|int, label: string, links?: array<string, list<string|int>>}>> $catalogs */
    public function __construct(private readonly array $catalogs)
    {
    }

    public function name(): string
    {
        return InputManager::CATALOG_ADAPTER;
    }

    public function version(): int
    {
        return 1;
    }

    public function schema(): array
    {
        return [];
    }

    public function fetch(array $parameters, EngineContext $context): mixed
    {
        $options = [];
        foreach ($this->catalogs[$parameters['catalog']] ?? [] as $option) {
            foreach ($parameters['filters'] as $filter) {
                $linked = $option['links'][$filter['catalog'] ?? $filter['question']] ?? [];
                $wanted = is_array($filter['value']) ? $filter['value'] : [$filter['value']];
                if (array_filter($wanted, static fn (string|int $v): bool => in_array($v, $linked, true)) === []) {
                    continue 2;
                }
            }
            $options[] = ['value' => $option['value'], 'label' => $option['label']];
        }

        return $options;
    }
}
