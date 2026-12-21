<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Validation\ErrorCode;
use Hugf\FormEngine\Validation\ValidationError;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ValidationErrorTest extends TestCase
{
    #[Test]
    public function tiene_siempre_la_misma_forma_en_json(): void
    {
        $error = ValidationError::of(ErrorCode::OutOfRange, 'services[2].patients', 'Debe ser 0 o más.', ['min' => 0]);

        self::assertSame(
            '{"code":"OUT_OF_RANGE","path":"services[2].patients","message":"Debe ser 0 o más.","parameters":{"min":0}}',
            json_encode($error, JSON_UNESCAPED_UNICODE),
        );
    }
}
