<?php

/**
 * Ejemplo 2. Añadir un tipo de pregunta propio de la aplicación (`email`) sin
 * tocar el motor: se implementa la interfaz QuestionType y se registra.
 *
 *   php examples/php/02-custom-question-type.php
 */

declare(strict_types=1);

require __DIR__ . '/../../php/vendor/autoload.php';

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\FormEngine;
use Hugf\FormEngine\QuestionTypes\BaseQuestionType;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Support\MemoryActivityLog;
use Hugf\FormEngine\Support\SimpleContext;
use Hugf\FormEngine\Validation\ValidationContext;
use Hugf\FormEngine\Validation\ValidationError;

/**
 * Dirección de correo electrónico. Usa un código de error propio
 * (INVALID_EMAIL) y su propio mensaje.
 */
final class EmailType extends BaseQuestionType
{
    public function name(): string
    {
        return 'email';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (is_string($value) && filter_var($value, FILTER_VALIDATE_EMAIL) !== false) {
            return [];
        }

        return [new ValidationError('INVALID_EMAIL', $path, 'Indique una dirección de correo válida.')];
    }

    public function normalize(mixed $value, array $question): mixed
    {
        return is_string($value) ? strtolower(trim($value)) : $value;
    }
}

$registry = PieceRegistry::withBuiltins();
$registry->register(new EmailType());

$engine = new FormEngine(EngineConfig::defaults(), $registry, new MemoryActivityLog());
$engine->load(<<<'JSON5'
    // Formulario de contacto: usa el tipo propio `email`.
    {
      format: 1,
      sections: [{
        title: 'Contacto',
        elements: [
          { key: 'name', type: 'short_text', label: 'Nombre', required: true },
          { key: 'email', type: 'email', label: 'Correo', required: true },
        ],
      }],
    }
    JSON5, new SimpleContext());

foreach (['persona@example.invalid', 'no-es-un-correo'] as $email) {
    $errors = $engine->validate(['name' => 'Ana', 'email' => $email]);
    echo $email . ': ' . ($errors === [] ? 'correcto' : "[{$errors[0]->code}] {$errors[0]->message}") . "\n";
}

echo 'Inventario: ' . implode(', ', array_keys($registry->inventory()['question_type'])) . "\n";
