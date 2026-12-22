<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Definition;

use Hugf\FormEngine\Validation\ValidationError;

/**
 * Resultado de comprobar una definición antes de publicarla.
 */
final readonly class CheckResult implements \JsonSerializable
{
    /**
     * @param list<ValidationError> $errors Errores INVALID_DEFINITION, con la ruta de lo que falla
     * @param array<string, array<string, int>> $pieces Piezas que usa la definición y su versión,
     *        por clase de pieza (question_type, input, output, hook). La aplicación las guarda con la
     *        versión publicada, que se trata siempre con ellas (M-14). Vacío si hay errores.
     */
    public function __construct(
        public array $errors,
        public array $pieces,
    ) {
    }

    /** Si la definición se puede publicar. */
    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /** @return array{errors: list<ValidationError>, pieces: array<string, array<string, int>>} */
    public function jsonSerialize(): array
    {
        return ['errors' => $this->errors, 'pieces' => $this->pieces];
    }
}
