<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Input;

use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Exceptions\InvalidAdapterResultException;
use Hugf\FormEngine\Registry\PieceRegistry;

/**
 * Gestor de entradas: pide a los adaptadores de entrada los datos que el
 * motor no tiene. Es el único sitio desde el que se llama a un adaptador de
 * entrada, así que es donde se engancharán los hooks (M-33).
 *
 * Opciones de un catálogo (M-34): las preguntas `catalog` usan el adaptador
 * registrado como `catalog`. Recibe estos parámetros:
 *
 * - `catalog`: código del catálogo (p. ej. "ITEMS");
 * - `question`: clave de la pregunta;
 * - `filters`: una entrada `{question, catalog, value}` por cada pregunta de su
 *   `dependsOn`, con su respuesta (un valor o una lista) y su catálogo, si lo tiene;
 * - `values` (solo al validar): los valores elegidos, por si el adaptador
 *   prefiere consultar solo esos.
 *
 * Y devuelve una lista de `{value, label}`. Si falta la respuesta de alguna
 * pregunta de la que depende, no se llama al adaptador: no hay opciones.
 *
 * Caché dentro de la petición: los mismos parámetros solo se piden una vez
 * mientras viva el gestor (la aplicación crea el motor en cada petición). Al
 * validar, si ya están en caché todas las opciones con los mismos filtros, se
 * usan sin volver a llamar al adaptador.
 */
final class InputManager
{
    /** Nombre del adaptador de entrada que da las opciones de los catálogos. */
    public const CATALOG_ADAPTER = 'catalog';

    /** @var array<string, list<CatalogOption>> */
    private array $cache = [];

    public function __construct(
        private readonly PieceRegistry $registry,
        private readonly ActivityLog $activityLog,
    ) {
    }

    /**
     * Opciones de una pregunta de catálogo con las respuestas dadas (ya con las
     * de las preguntas ocultas vaciadas).
     *
     * @param array<string, mixed> $question Pregunta de tipo `catalog`
     * @param array<string, mixed> $answers Respuestas efectivas
     * @param list<string|int>|null $values Valores elegidos, solo al validar
     * @return list<CatalogOption>
     */
    public function catalogOptions(FormDefinition $definition, array $question, array $answers, EngineContext $context, ?array $values = null): array
    {
        $filters = [];
        foreach ($question['dependsOn'] ?? [] as $dependency) {
            $value = $answers[$dependency] ?? null;
            if ($value === null || $value === '' || $value === []) {
                return [];
            }
            $depends = $definition->question((string) $dependency);
            $filters[] = [
                'question' => $dependency,
                'catalog' => ($depends['type'] ?? null) === 'catalog' ? ($depends['catalog'] ?? null) : null,
                'value' => $value,
            ];
        }
        $parameters = ['catalog' => (string) ($question['catalog'] ?? ''), 'question' => (string) $question['key'], 'filters' => $filters];
        // Si ya se pidieron todas las opciones con estos filtros, sirven también para validar.
        $allKey = (string) json_encode($parameters);
        if ($values !== null && !isset($this->cache[$allKey])) {
            $parameters['values'] = $values;
        }

        $cacheKey = (string) json_encode($parameters);
        if (isset($this->cache[$cacheKey])) {
            $this->activityLog->record('input.fetch', self::CATALOG_ADAPTER, 'CACHED', ['catalog' => $parameters['catalog']]);

            return $this->cache[$cacheKey];
        }

        $adapter = $this->registry->get(InputAdapter::class, self::CATALOG_ADAPTER);
        $options = self::toOptions($adapter->fetch($parameters, $context));
        $this->activityLog->record('input.fetch', self::CATALOG_ADAPTER, 'OK', ['catalog' => $parameters['catalog'], 'options' => count($options)]);

        return $this->cache[$cacheKey] = $options;
    }

    /** Vacía la caché, por si el motor se reutiliza entre peticiones. */
    public function clearCache(): void
    {
        $this->cache = [];
    }

    /** @return list<CatalogOption> */
    private static function toOptions(mixed $result): array
    {
        if (!is_array($result) || !array_is_list($result)) {
            throw InvalidAdapterResultException::for(self::CATALOG_ADAPTER, 'una lista de opciones');
        }
        $options = [];
        foreach ($result as $item) {
            if ($item instanceof CatalogOption) {
                $options[] = $item;
                continue;
            }
            $value = is_array($item) ? ($item['value'] ?? null) : null;
            $label = is_array($item) ? ($item['label'] ?? null) : null;
            if (!(is_string($value) || is_int($value)) || !is_string($label)) {
                throw InvalidAdapterResultException::for(self::CATALOG_ADAPTER, 'opciones con «value» (texto o entero) y «label» (texto)');
            }
            $options[] = new CatalogOption($value, $label);
        }

        return $options;
    }
}
