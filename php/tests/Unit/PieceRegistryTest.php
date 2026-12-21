<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Contracts\QuestionType;
use Hugf\FormEngine\Exceptions\DuplicatePieceException;
use Hugf\FormEngine\Exceptions\UnknownPieceException;
use Hugf\FormEngine\Registry\PieceRegistry;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PieceRegistryTest extends TestCase
{
    #[Test]
    public function registra_y_devuelve_una_pieza_por_nombre_y_version(): void
    {
        $registry = new PieceRegistry();
        $v1 = new FakeQuestionType('fecha', 1);
        $v2 = new FakeQuestionType('fecha', 2);
        $registry->register($v1);
        $registry->register($v2);

        self::assertSame($v1, $registry->get(QuestionType::class, 'fecha', 1));
        self::assertSame($v2, $registry->get(QuestionType::class, 'fecha'), 'Sin versión, la más reciente');
        self::assertSame(['question_type' => ['fecha' => [1, 2]]], $registry->inventory());
    }

    #[Test]
    public function no_admite_la_misma_version_dos_veces(): void
    {
        $registry = new PieceRegistry();
        $registry->register(new FakeQuestionType('fecha', 1));

        $this->expectException(DuplicatePieceException::class);
        $registry->register(new FakeQuestionType('fecha', 1));
    }

    #[Test]
    public function avisa_si_la_pieza_no_existe(): void
    {
        $this->expectException(UnknownPieceException::class);

        (new PieceRegistry())->get(QuestionType::class, 'firma', 1);
    }
}

final class FakeQuestionType implements QuestionType
{
    public function __construct(private string $name, private int $version)
    {
    }

    public function name(): string { return $this->name; }
    public function version(): int { return $this->version; }
    public function schema(): array { return []; }
    public function validate(mixed $value, array $question, string $path): array { return []; }
    public function normalize(mixed $value, array $question): mixed { return $value; }
    public function excelColumns(array $question): array { return []; }
    public function hasStatistics(array $question): bool { return false; }
}
