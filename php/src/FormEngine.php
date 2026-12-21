<?php

declare(strict_types=1);

namespace Hugf\FormEngine;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use Hugf\FormEngine\Exceptions\NotImplementedException;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ValidationError;

/**
 * Fachada del motor: única puerta de entrada. La aplicación no usa ningún
 * otro componente interno directamente.
 *
 * Fase 1 en construcción: load() ya lee la definición; el resto de métodos
 * están declarados y documentados y se completan en esta fase.
 */
final class FormEngine
{
    private readonly DefinitionReader $reader;

    private ?FormDefinition $definition = null;

    private ?EngineContext $context = null;

    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly ActivityLog $activityLog,
    ) {
        $this->reader = new DefinitionReader();
    }

    public function config(): EngineConfig
    {
        return $this->config;
    }

    public function registry(): PieceRegistry
    {
        return $this->registry;
    }

    /**
     * Carga una definición: el JSON5 que la aplicación lee de su base de
     * datos, o el JSON ya leído (JSON es JSON5 válido).
     *
     * @throws InvalidDefinitionException Si la definición no se puede leer
     */
    public function load(string $definitionSource, EngineContext $context): FormDefinition
    {
        $this->definition = $this->reader->read($definitionSource);
        $this->context = $context;
        $this->activityLog->record('definition.read', 'definition_reader', 'OK', [
            'format' => $this->definition->format,
            'fingerprint' => $this->definition->fingerprint(),
        ]);

        return $this->definition;
    }

    /** Definición cargada, o null si todavía no se ha cargado ninguna. */
    public function definition(): ?FormDefinition
    {
        return $this->definition;
    }

    /**
     * Qué preguntas se ven y cuáles son obligatorias con las respuestas dadas.
     *
     * @param array<string, mixed> $answers
     * @return array{visible: list<string>, required: list<string>}
     */
    public function evaluate(array $answers): array
    {
        throw NotImplementedException::feature('FormEngine::evaluate');
    }

    /**
     * Valida las respuestas: tipos, obligatorias y reglas entre preguntas.
     *
     * @param array<string, mixed> $answers
     * @return list<ValidationError>
     */
    public function validate(array $answers, bool $submitting = true): array
    {
        throw NotImplementedException::feature('FormEngine::validate');
    }

    /**
     * Opciones de una pregunta de catálogo, filtradas por las respuestas de
     * las que depende.
     *
     * @param array<string, mixed> $answers
     * @return list<array{valor: int|string, texto: string}>
     */
    public function options(string $questionKey, array $answers): array
    {
        throw NotImplementedException::feature('FormEngine::options');
    }

    /**
     * Comprueba una definición antes de publicarla: esquema, piezas,
     * expresiones y circuito.
     *
     * @return list<ValidationError>
     */
    public function check(string $definitionJson): array
    {
        throw NotImplementedException::feature('FormEngine::check');
    }

    /**
     * Lanza un evento del ciclo de la solicitud (guardar, enviar, un paso):
     * ejecuta sus hooks y sus salidas.
     */
    public function dispatch(string $event, EngineContext $context): void
    {
        throw NotImplementedException::feature('FormEngine::dispatch');
    }
}
