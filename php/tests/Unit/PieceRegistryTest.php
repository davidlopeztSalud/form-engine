<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Tests\Unit;

use Hugf\FormEngine\Contracts\QuestionType;
use Hugf\FormEngine\Exceptions\DuplicatePieceException;
use Hugf\FormEngine\Exceptions\UnknownPieceException;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ValidationContext;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PieceRegistryTest extends TestCase
{
    #[Test]
    public function registra_y_devuelve_una_pieza_por_nombre_y_version(): void
    {
        $registry = new PieceRegistry();
        $v1 = new FakeQuestionType('date', 1);
        $v2 = new FakeQuestionType('date', 2);
        $registry->register($v1);
        $registry->register($v2);

        self::assertSame($v1, $registry->get(QuestionType::class, 'date', 1));
        self::assertSame($v2, $registry->get(QuestionType::class, 'date'), 'Sin versión, la más reciente');
        self::assertSame(['question_type' => ['date' => [1, 2]]], $registry->inventory());
    }

    #[Test]
    public function no_admite_la_misma_version_dos_veces(): void
    {
        $registry = new PieceRegistry();
        $registry->register(new FakeQuestionType('date', 1));

        $this->expectException(DuplicatePieceException::class);
        $registry->register(new FakeQuestionType('date', 1));
    }

    #[Test]
    public function el_registro_con_los_tipos_incluidos_trae_los_nueve(): void
    {
        $inventory = PieceRegistry::withBuiltins()->inventory()['question_type'];
        ksort($inventory);

        self::assertSame([
            'catalog' => [1], 'choice' => [1], 'date' => [1], 'file' => [1], 'long_text' => [1],
            'number' => [1], 'short_text' => [1], 'table' => [1], 'yes_no' => [1],
        ], $inventory);
    }

    #[Test]
    public function avisa_si_la_pieza_no_existe(): void
    {
        $this->expectException(UnknownPieceException::class);

        (new PieceRegistry())->get(QuestionType::class, 'signature', 1);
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
    public function validate(mixed $value, array $question, string $path, ValidationContext $context): array { return []; }
    public function normalize(mixed $value, array $question): mixed { return $value; }
    public function exportColumns(array $question): array { return []; }
    public function hasStatistics(array $question): bool { return false; }
}
