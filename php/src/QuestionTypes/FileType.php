<?php

declare(strict_types=1);

namespace Hugf\FormEngine\QuestionTypes;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationContext;

/**
 * Archivos pedidos en una pregunta (`file`). La respuesta es la lista de los
 * archivos que la aplicación ya ha recibido, descritos por
 * `{ name, size, type }`: nombre, tamaño en bytes y tipo MIME. El motor no
 * recibe ni guarda los archivos: solo comprueba sus límites.
 *
 * Parámetros: `maxFiles`, `maxMb` y `types`. Si la pregunta no los indica,
 * se usan los de la configuración (`attachments.*`).
 */
final class FileType extends BaseQuestionType
{
    public function name(): string
    {
        return 'file';
    }

    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array
    {
        if (!self::isList($value)) {
            return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
        }
        foreach ($value as $file) {
            if (!is_array($file) || !is_string($file['name'] ?? null) || !is_int($file['size'] ?? null)
                || $file['size'] < 0 || !is_string($file['type'] ?? null)) {
                return [$context->error(ErrorCode::InvalidType, $path, 'invalid_type')];
            }
        }
        $maxFiles = $question['maxFiles'] ?? $context->config->attachmentsMaxFiles;
        $maxMb = $question['maxMb'] ?? $context->config->attachmentsMaxMb;
        $types = $question['types'] ?? $context->config->attachmentTypes;

        $errors = [];
        if (count($value) > $maxFiles) {
            $errors[] = $context->error(ErrorCode::InvalidAttachment, $path, 'max_files', ['maxFiles' => $maxFiles]);
        }
        foreach ($value as $index => $file) {
            $filePath = sprintf('%s[%d]', $path, $index);
            if ($file['size'] > $maxMb * 1024 * 1024) {
                $errors[] = $context->error(ErrorCode::InvalidAttachment, $filePath, 'file_size', ['maxMb' => $maxMb]);
            }
            if (!in_array($file['type'], $types, true)) {
                $errors[] = $context->error(ErrorCode::InvalidAttachment, $filePath, 'file_type', ['type' => $file['type']]);
            }
        }

        return $errors;
    }

    public function exportColumns(array $question): array
    {
        return [];
    }
}
