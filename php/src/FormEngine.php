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
use Hugf\FormEngine\Validation\Validator;

/**
 * Fachada del motor: única puerta de entrada. La aplicación no usa ningún
 * otro componente interno directamente.
 *
 * Fase 1: load() lee la definición, evaluate() calcula qué se ve y qué es
 * obligatorio y validate() valida las respuestas. options(), check() y
 * dispatch() están declarados y documentados, y se completan en las fases
 * siguientes (lanzan NotImplementedException).
 */
final class FormEngine
{
    private readonly DefinitionReader $reader;

    private readonly ExpressionEvaluator $expressions;

    private readonly VisibilityEvaluator $visibility;

    private readonly Validator $validator;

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
        $this->validator = new Validator($config, $registry, $this->expressions);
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
     * Valida las respuestas. Al enviar ($submitting = true): tipos, obligatorias
     * y reglas entre preguntas. Al guardar un borrador: solo los tipos de las
     * respuestas que hay. Las preguntas ocultas no se validan.
     *
     * Anota en el registro de actividad cuántos errores hay y sus códigos y
     * rutas, nunca los valores.
     *
     * @param array<string, mixed> $answers
     * @return list<ValidationError>
     *
     * @throws \LogicException Si todavía no se ha cargado ninguna definición
     */
    public function validate(array $answers, bool $submitting = true): array
    {
        $errors = $this->validator->validate($this->requireDefinition(), $answers, $submitting);
        $this->activityLog->record('submission.validate', 'validator', $errors === [] ? 'OK' : 'ERRORS', [
            'submitting' => $submitting,
            'errors' => array_map(static fn (ValidationError $e): string => $e->code . ' ' . $e->path, $errors),
        ]);

        return $errors;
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
     * Lanza un evento del ciclo del envío (guardar, enviar, un paso):
     * ejecuta sus hooks y sus salidas.
     */
    public function dispatch(string $event, EngineContext $context): void
    {
        throw NotImplementedException::feature('FormEngine::dispatch');
    }
}
