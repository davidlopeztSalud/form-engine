<?php

/**
 * Ejemplo 3. Cambiar la configuración sin tocar el código del motor: los
 * límites por defecto de los archivos y de las expresiones. Una pregunta
 * que indica sus propios límites los mantiene.
 *
 *   php examples/php/03-configuration.php
 */

declare(strict_types=1);

require __DIR__ . '/../../php/vendor/autoload.php';

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Exceptions\InvalidConfigException;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\MemoryActivityLog;
use Hugf\FormEngine\Support\SimpleContext;

// La aplicación construye la configuración desde la suya (por ejemplo, variables de entorno).
$config = EngineConfig::fromArray([
    'attachments' => ['max_files' => 1, 'max_mb' => 2, 'types' => ['application/pdf']],
]);

$engine = new FormEngine($config, PieceRegistry::withBuiltins(), new MemoryActivityLog());
$engine->load(<<<'JSON5'
    {
      format: 1,
      sections: [{
        title: 'Documentación',
        elements: [
          // Sin límites propios: usa los de la configuración (1 archivo PDF de 2 MB).
          { key: 'report', type: 'file', label: 'Informe' },
          // Con límites propios.
          { key: 'photos', type: 'file', label: 'Fotos', maxFiles: 3, types: ['image/jpeg'] },
        ],
      }],
    }
    JSON5, new SimpleContext());

$errors = $engine->validate([
    'report' => [
        ['name' => 'a.pdf', 'size' => 1000, 'type' => 'application/pdf'],
        ['name' => 'b.pdf', 'size' => 1000, 'type' => 'application/pdf'],
    ],
    'photos' => [
        ['name' => '1.jpg', 'size' => 1000, 'type' => 'image/jpeg'],
        ['name' => '2.jpg', 'size' => 1000, 'type' => 'image/jpeg'],
    ],
]);
foreach ($errors as $error) {
    echo "[{$error->code}] {$error->path}: {$error->message}\n";
}

// Una configuración no válida no se acepta: dice qué parámetro falla.
try {
    EngineConfig::fromArray(['max_expression_depth' => 0]);
} catch (InvalidConfigException $e) {
    echo 'Configuración rechazada: ' . $e->getMessage() . "\n";
}
