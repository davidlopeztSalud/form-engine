<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Contracts;

use Hugf\FormEngine\Validation\ValidationContext;
use Hugf\FormEngine\Validation\ValidationError;

/**
 * Tipo de pregunta: cómo se valida, se normaliza, sale en las exportaciones y
 * en las estadísticas. Su componente de pantalla está en el paquete de TypeScript.
 */
interface QuestionType extends Piece
{
    /**
     * Comprueba un valor que no está vacío. Si la pregunta está vacía, el
     * validador ya ha decidido si falta (obligatoria) y no llama aquí.
     *
     * @param array<string, mixed> $question Pregunta tal como está en la definición
     * @param string $path Ruta de la pregunta, p. ej. "items[2].quantity"
     * @return list<ValidationError>
     */
    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array;

    /**
     * Deja el valor en su forma canónica antes de guardarlo.
     *
     * @param array<string, mixed> $question
     */
    public function normalize(mixed $value, array $question): mixed;

    /**
     * Columnas con las que la pregunta sale en las exportaciones.
     *
     * @param array<string, mixed> $question
     * @return list<array{key: string, label: string}>
     */
    public function exportColumns(array $question): array;

    /**
     * Si la pregunta admite gráfico automático en las estadísticas.
     *
     * @param array<string, mixed> $question
     */
    public function hasStatistics(array $question): bool;
}
