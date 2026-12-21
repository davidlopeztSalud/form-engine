<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

use Hugf\FormEngine\Validation\ValidationError;

/**
 * Tipo de pregunta: cómo se valida, se normaliza, sale en el Excel y en las
 * estadísticas. Su componente de pantalla está en el paquete de TypeScript.
 */
interface QuestionType extends Piece
{
    /**
     * @param array<string, mixed> $question Pregunta tal como está en la definición
     * @return list<ValidationError>
     */
    public function validate(mixed $value, array $question, string $path): array;

    /** Deja el valor en su forma canónica antes de guardarlo. */
    public function normalize(mixed $value, array $question): mixed;

    /**
     * Columnas con las que la pregunta sale en el Excel.
     *
     * @param array<string, mixed> $question
     * @return list<array{key: string, label: string}>
     */
    public function excelColumns(array $question): array;

    /** Si la pregunta admite gráfico automático en las estadísticas. */
    public function hasStatistics(array $question): bool;
}
