<?php

/**
 * Ejemplo 4. Desplegables de catálogo que dependen unos de otros (centro →
 * departamento → artículo). La aplicación escribe un adaptador de entrada
 * `catalog` que lee sus datos; el motor le pide las opciones ya filtradas y,
 * al enviar, comprueba con él que lo elegido es válido.
 *
 *   php examples/php/04-dependent-dropdowns.php
 */

declare(strict_types=1);

require __DIR__ . '/../../php/vendor/autoload.php';

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\MemoryActivityLog;
use Hugf\FormEngine\Support\SimpleContext;

/**
 * Adaptador `catalog` de la aplicación. Aquí lee de unos arrays; una
 * aplicación real haría una consulta con parámetros a sus tablas.
 */
final class CatalogFromDatabase implements InputAdapter
{
    /** Opciones de cada catálogo y con qué opción de otro catálogo están vinculadas. */
    private const ROWS = [
        'CENTERS' => [[1, 'Centro norte', null], [2, 'Centro sur', null]],
        'DEPARTMENTS' => [[4, 'Compras', 1], [5, 'Almacén', 1], [6, 'Mantenimiento', 2]],
        'ITEMS' => [['P-200', 'Proyector', 4], ['S-10', 'Silla', 5], ['H-3', 'Taladro', 6]],
    ];

    /** @var list<string> Lo que ha recibido, para enseñarlo en el ejemplo */
    public array $calls = [];

    public function name(): string
    {
        return 'catalog';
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
        // $parameters: catalog, question, filters [{question, catalog, value}] y, al validar, values.
        $parent = $parameters['filters'][0]['value'] ?? null;
        $this->calls[] = $parameters['catalog'] . ($parent === null ? '' : " vinculadas a $parent");

        $options = [];
        foreach (self::ROWS[$parameters['catalog']] ?? [] as [$value, $label, $linkedTo]) {
            if ($parent === null || $linkedTo === $parent) {
                $options[] = ['value' => $value, 'label' => $label];
            }
        }

        return $options;
    }
}

$adapter = new CatalogFromDatabase();
$registry = PieceRegistry::withBuiltins();
$registry->register($adapter);
$engine = new FormEngine(EngineConfig::defaults(), $registry, new MemoryActivityLog());
$engine->load((string) file_get_contents(__DIR__ . '/../../spec/definitions/material-request.json5'), new SimpleContext(userId: 7));

$labels = static fn (array $options): string => implode(', ', array_map(static fn ($o): string => $o->label, $options));
$answers = ['requestType' => 'PURCHASE', 'quantity' => 1, 'reason' => 'Reposición'];

echo 'Artículos sin departamento: [' . $labels($engine->options('item', $answers)) . "]\n";
$answers['center'] = 1;
echo 'Departamentos del centro norte: ' . $labels($engine->options('department', $answers)) . "\n";
$answers['department'] = 4;
echo 'Artículos de Compras: ' . $labels($engine->options('item', $answers)) . "\n";
$answers['item'] = 'P-200';
echo 'Errores al enviar: ' . count($engine->validate($answers)) . "\n";

// Alguien envía un artículo de otro departamento (por ejemplo, saltándose la pantalla).
$answers['item'] = 'H-3';
foreach ($engine->validate($answers) as $error) {
    echo "Error al enviar: [{$error->code}] {$error->path}: {$error->message}\n";
}

echo 'Consultas al adaptador: ' . implode('; ', $adapter->calls) . "\n";
