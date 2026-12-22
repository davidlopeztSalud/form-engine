<?php

declare(strict_types=1);

namespace Hugf\FormEngine\Registry;

use Hugf\FormEngine\Contracts\Hook;
use Hugf\FormEngine\Contracts\InputAdapter;
use Hugf\FormEngine\Contracts\OutputAdapter;
use Hugf\FormEngine\Contracts\Piece;
use Hugf\FormEngine\Contracts\QuestionType;
use Hugf\FormEngine\Contracts\Rule;
use Hugf\FormEngine\Exceptions\DuplicatePieceException;
use Hugf\FormEngine\Exceptions\UnknownPieceException;
use Hugf\FormEngine\QuestionTypes\BuiltinQuestionTypes;

/**
 * Registro de piezas: el motor solo usa lo que está dado de alta aquí. Cada
 * pieza se guarda por su clase, su nombre y su versión mayor; pueden
 * convivir varias versiones de la misma pieza.
 */
final class PieceRegistry
{
    /** @var array<string, array<string, array<int, Piece>>> */
    private array $pieces = [];

    private const KINDS = [
        QuestionType::class => 'question_type',
        Rule::class => 'rule',
        InputAdapter::class => 'input',
        OutputAdapter::class => 'output',
        Hook::class => 'hook',
    ];

    /**
     * Registro con los tipos de pregunta que trae el motor ya dados de alta.
     * La aplicación añade después sus propias piezas.
     */
    public static function withBuiltins(): self
    {
        $registry = new self();
        foreach (BuiltinQuestionTypes::all() as $type) {
            $registry->register($type);
        }

        return $registry;
    }

    public function register(Piece $piece): void
    {
        $kind = self::kindOf($piece);
        if (isset($this->pieces[$kind][$piece->name()][$piece->version()])) {
            throw DuplicatePieceException::for($kind, $piece->name(), $piece->version());
        }
        $this->pieces[$kind][$piece->name()][$piece->version()] = $piece;
    }

    /**
     * Devuelve una pieza. Sin versión, la más reciente; las versiones de
     * formulario publicadas piden siempre una versión concreta.
     *
     * @template T of Piece
     * @param class-string<T> $kindClass
     * @return T
     */
    public function get(string $kindClass, string $name, ?int $version = null): Piece
    {
        $kind = self::KINDS[$kindClass] ?? $kindClass;
        $versions = $this->pieces[$kind][$name] ?? [];
        if ($versions === []) {
            throw UnknownPieceException::for($kind, $name, $version);
        }
        if ($version === null) {
            return $versions[max(array_keys($versions))];
        }
        if (!isset($versions[$version])) {
            throw UnknownPieceException::for($kind, $name, $version);
        }

        return $versions[$version];
    }

    /** @param class-string<Piece> $kindClass */
    public function has(string $kindClass, string $name, ?int $version = null): bool
    {
        $kind = self::KINDS[$kindClass] ?? $kindClass;
        if ($version === null) {
            return isset($this->pieces[$kind][$name]);
        }

        return isset($this->pieces[$kind][$name][$version]);
    }

    /**
     * Inventario de lo registrado, para el comando que lista las piezas.
     *
     * @return array<string, array<string, list<int>>>
     */
    public function inventory(): array
    {
        $out = [];
        foreach ($this->pieces as $kind => $names) {
            foreach ($names as $name => $versions) {
                $list = array_keys($versions);
                sort($list);
                $out[$kind][$name] = $list;
            }
        }

        return $out;
    }

    private static function kindOf(Piece $piece): string
    {
        foreach (self::KINDS as $interface => $kind) {
            if ($piece instanceof $interface) {
                return $kind;
            }
        }

        throw new \InvalidArgumentException(sprintf('La clase %s no es de ningún tipo de pieza conocido.', $piece::class));
    }
}
