<?php

/**
 * Ejemplo 1. Cargar una definición, ver qué preguntas se ven y validar un envío,
 * primero como borrador y después al enviarlo.
 *
 * Ejecutar desde la raíz del repositorio (tras `composer install` en php/):
 *   php examples/php/01-validate-submission.php
 */

declare(strict_types=1);

require __DIR__ . '/../../php/vendor/autoload.php';

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\MemoryActivityLog;
use Hugf\FormEngine\Support\SimpleContext;

// 1. El motor: configuración por defecto, los tipos de pregunta incluidos y un registro de actividad.
$activity = new MemoryActivityLog();
$engine = new FormEngine(EngineConfig::defaults(), PieceRegistry::withBuiltins(), $activity);

// 2. La aplicación lee la definición de donde la guarde y se la entrega al motor.
$definition = $engine->load(
    (string) file_get_contents(__DIR__ . '/../../spec/definitions/material-request.json5'),
    new SimpleContext(userId: 7),
);
echo "Definición cargada (formato {$definition->format}), huella " . substr($definition->fingerprint(), 0, 12) . "…\n";

// 3. Un préstamo cuya fecha de devolución es anterior a la de inicio.
$answers = [
    'center' => 1,
    'department' => 4,
    'item' => 'P-200',
    'requestType' => 'LOAN',
    'quantity' => 2,
    'reason' => 'Préstamo para una jornada',
    'startDate' => '2027-03-10',
    'endDate' => '2027-03-01',
];

$evaluation = $engine->evaluate($answers);
echo 'Preguntas visibles: ' . implode(', ', $evaluation->visible) . "\n";
echo 'Obligatorias: ' . implode(', ', $evaluation->required) . "\n";

// 4. Como borrador no se comprueban las reglas entre preguntas.
echo 'Errores al guardar el borrador: ' . count($engine->validate($answers, submitting: false)) . "\n";

// 5. Al enviar, sí.
foreach ($engine->validate($answers) as $error) {
    echo "Error al enviar: [{$error->code}] {$error->path}: {$error->message}\n";
}

// 6. Corregida la fecha, el envío es válido.
$answers['endDate'] = '2027-03-20';
echo 'Errores al enviar corregido: ' . count($engine->validate($answers)) . "\n";

// 7. El registro de actividad guarda códigos y rutas, nunca los valores de las respuestas.
echo 'Actividad: ' . implode(', ', array_map(static fn (array $e): string => "{$e['event']} {$e['result']}", $activity->entries)) . "\n";
