<?php

/**
 * Ejemplo 5. Comprobar una definición antes de publicarla. Quien define los
 * formularios la escribe a mano en JSON5; antes de publicar una versión, que
 * ya no se podrá cambiar, la aplicación llama a check() y solo publica si no
 * hay errores, guardando las versiones de las piezas que usa.
 *
 *   php examples/php/05-check-before-publishing.php
 */

declare(strict_types=1);

require __DIR__ . '/../../php/vendor/autoload.php';

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\ArrayCatalogAdapter;
use Hugf\FormEngine\Support\MemoryActivityLog;

$registry = PieceRegistry::withBuiltins();
$registry->register(new ArrayCatalogAdapter([]));
$engine = new FormEngine(EngineConfig::defaults(), $registry, new MemoryActivityLog());

// Una definición con tres errores: una clave repetida, una condición que cita una
// pregunta que no existe y un «mayor que» sobre un texto.
$draft = <<<'JSON5'
    {
      format: 1,
      sections: [{
        title: 'Solicitud',
        elements: [
          { key: 'title', type: 'short_text', label: 'Título', required: true },
          { key: 'title', type: 'long_text', label: 'Descripción' },
          { key: 'urgent', type: 'yes_no', label: 'Urgente', visibleIf: { question: 'priority', op: 'eq', value: 'HIGH' } },
          { key: 'notes', type: 'long_text', label: 'Notas', requiredIf: { question: 'title', op: 'gt', value: 10 } },
        ],
      }],
    }
    JSON5;

$result = $engine->check($draft);
echo $result->isValid() ? "Se puede publicar\n" : "No se puede publicar:\n";
foreach ($result->errors as $error) {
    echo "  {$error->path}: {$error->message}\n";
}

// La definición corregida se puede publicar, y dice qué piezas usa y en qué versión.
$fixed = (string) file_get_contents(__DIR__ . '/../../spec/definitions/material-request.json5');
$result = $engine->check($fixed);
echo $result->isValid() ? 'Se puede publicar. ' : 'No se puede publicar. ';
echo 'Piezas: ' . json_encode($result->pieces) . "\n";
