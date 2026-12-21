<?php

declare(strict_types=1);

namespace Hugf\FormEngine;

use Hugf\FormEngine\Config\EngineConfig;
use Hugf\FormEngine\Contracts\ActivityLog;
use Hugf\FormEngine\Contracts\EngineContext;
use Hugf\FormEngine\Definition\DefinitionReader;
use Hugf\FormEngine\Definition\FormDefinition;
use Hugf\FormEngine\Exceptions\InvalidDefinitionException;
use Hugf\FormEngine\Expressions\ExpressionEvaluator;
use Hugf\FormEngine\Logic\Evaluation;
use Hugf\FormEngine\Logic\VisibilityEvaluator;
use Hugf\FormEngine\Exceptions\NotImplementedException;
use Hugf\FormEngine\Registry\PieceRegistry;
use Hugf\FormEngine\Validation\ValidationError;

/**
 * Fachada del motor: única puerta de entrada. La aplicación no usa ningún
 * otro componente interno directamente.
 *
 * Fase 1 en construcción: load() lee la definición y evaluate() calcula qué se ve y qué es obligatorio; el resto de métodos
 * están declarados y documentados y se completan en esta fase.
 */
final class FormEngine
{
    private readonly DefinitionReader $reader;

    private readonly ExpressionEvaluator $expressions;

    private readonly VisibilityEvaluator $visibility;

    private ?FormDefinition $definition = null;

    private ?EngineContext $context = null;

    public function __construct(
        private readonly EngineConfig $config,
        private readonly PieceRegistry $registry,
        private readonly ActivityLog $activityLog,
    ) {
        $this->reader = new DefinitionReader();
        $this->expressions = new ExpressionEvaluator($config);
        $this->visibility = new VisibilityEvaluator($this->expressions);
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
     * Una pregunta oculta cuenta como vacía para las demás condiciones.
     *
     * @param array<string, mixed> $answers
     *
     * @throws \LogicException Si todavía no se ha cargado ninguna definición
     */
    public function evaluate(array $answers): Evaluation
    {
        return $this->visibility->evaluate($this->requireDefinition(), $answers);
    }

    private function requireDefinition(): FormDefinition
    {
        return $this->definition ?? throw new \LogicException('Primero hay que cargar una definición con load().');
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
