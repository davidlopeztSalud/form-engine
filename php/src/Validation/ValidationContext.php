<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Validation;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\QuestionType;
use Hugf\FormEngine\Registry\PieceRegistry;

/**
 * Lo que necesita un tipo de pregunta para validar: la configuración (límites
 * por defecto), el registro de piezas (para validar las columnas de una tabla
 * con su propio tipo) y si se está enviando o solo guardando un borrador.
 */
final readonly class ValidationContext
{
    public function __construct(
        public EngineConfig $config,
        public PieceRegistry $registry,
        public bool $submitting,
    ) {
    }

    /** Tipo de pregunta registrado con ese nombre (la versión más reciente). */
    public function type(string $name): QuestionType
    {
        return $this->registry->get(QuestionType::class, $name);
    }

    /**
     * Crea un error con su mensaje del catálogo.
     *
     * @param string $messageKey Clave del catálogo de mensajes (ver Messages)
     * @param array<string, scalar|null> $parameters
     */
    public function error(ErrorCode $code, string $path, string $messageKey, array $parameters = []): ValidationError
    {
        return ValidationError::of($code, $path, Messages::format($messageKey, $parameters), $parameters);
    }

    /**
     * Valida un valor con el tipo de su pregunta: si está vacío, solo comprueba
     * que no sea obligatorio al enviar; si no, aplica las comprobaciones del tipo.
     *
     * @param array<string, mixed> $question
     * @return list<ValidationError>
     */
    public function validateValue(mixed $value, array $question, string $path, bool $required): array
    {
        if (self::isEmpty($value)) {
            return $required && $this->submitting ? [$this->error(ErrorCode::Required, $path, 'required')] : [];
        }

        return $this->type((string) $question['type'])->validate($value, $question, $path, $this);
    }

    /** Una respuesta está vacía si no existe, es null, es un texto vacío o una lista vacía. */
    public static function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '' || $value === [];
    }
}
