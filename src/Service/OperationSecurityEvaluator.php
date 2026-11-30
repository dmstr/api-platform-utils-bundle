<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:47:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use ApiPlatform\Symfony\Security\ObjectVariableCheckerInterface;

/**
 * Switch-free evaluation of an API Platform operation's `security`
 * expression for the current token.
 *
 * The evaluator knows no feature switches. Callers decide what an
 * unavailable evaluator means for them (e.g. stay inactive, or deny every
 * operation that carries an expression), and whether to evaluate an
 * object-dependent expression without an object.
 *
 * Dependencies:
 * - `$resourceAccessChecker` (optional): API Platform's resource access
 *   checker. Absent without symfony/security-bundle; {@see isAvailable()}
 *   is false then and {@see evaluate()} denies every secured operation.
 * - `$objectVariableChecker` (optional): detects whether an expression
 *   references `object` or `previous_object`, without evaluating it. When
 *   it is not passed, the access checker is used if it implements
 *   {@see ObjectVariableCheckerInterface} (API Platform's Symfony
 *   ResourceAccessChecker does). When neither is available (API Platform
 *   3.x, no security bundle, a custom access checker), object dependency
 *   cannot be determined and every expression is conservatively assumed
 *   object-dependent — the same assumption API Platform's own
 *   AccessCheckerProvider makes when usage is not predictable.
 *
 * Evaluation fails closed: an expression that cannot be parsed (e.g. an
 * unknown variable such as `request`), a missing
 * symfony/expression-language (LogicException) and any other \Throwable
 * deny the operation.
 */
final class OperationSecurityEvaluator
{
    private readonly ?ObjectVariableCheckerInterface $objectVariableChecker;

    public function __construct(
        private readonly ?ResourceAccessCheckerInterface $resourceAccessChecker = null,
        ?ObjectVariableCheckerInterface $objectVariableChecker = null,
    ) {
        if (null === $objectVariableChecker && $resourceAccessChecker instanceof ObjectVariableCheckerInterface) {
            $objectVariableChecker = $resourceAccessChecker;
        }

        $this->objectVariableChecker = $objectVariableChecker;
    }

    /**
     * Whether security expressions can be evaluated at all (a resource
     * access checker is available).
     */
    public function isAvailable(): bool
    {
        return null !== $this->resourceAccessChecker;
    }

    /**
     * Whether the operation carries a non-empty `security` expression.
     */
    public function hasSecurityExpression(Operation $operation): bool
    {
        return '' !== $this->expressionOf($operation);
    }

    /**
     * Whether object dependency can be detected before evaluation (an
     * object-variable checker is available). When false,
     * {@see isObjectDependent()} assumes every expression is object-dependent.
     */
    public function canDetectObjectDependency(): bool
    {
        return null !== $this->objectVariableChecker;
    }

    /**
     * Whether the operation's expression references `object` or
     * `previous_object`, detected by parsing, not by evaluating.
     *
     * - no expression: false;
     * - no object-variable checker available: true (conservative);
     * - detection fails (e.g. parse error): false, so the expression is
     *   handed on to {@see evaluate()}, which fails closed.
     */
    public function isObjectDependent(Operation $operation): bool
    {
        $expression = $this->expressionOf($operation);
        if ('' === $expression) {
            return false;
        }

        if (null === $this->objectVariableChecker) {
            return true;
        }

        try {
            return $this->objectVariableChecker->usesObjectVariable(
                $expression,
                ['object' => null, 'previous_object' => null]
            );
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Evaluates the operation's expression for the current token, with
     * `object` set to `$object` (null when not given). Meant for
     * expressions that are not object-dependent, or when the caller has the
     * object at hand; `previous_object` is not defined.
     *
     * - no expression: Granted (nothing restricts the operation);
     * - evaluator unavailable: Denied;
     * - operation without resource class: Denied (cannot be evaluated);
     * - expression grants: Granted, denies: Denied;
     * - any \Throwable during evaluation: Denied.
     */
    public function evaluate(Operation $operation, ?object $object = null): OperationSecurityDecision
    {
        $expression = $this->expressionOf($operation);
        if ('' === $expression) {
            return OperationSecurityDecision::Granted;
        }

        $resourceClass = $operation->getClass();
        if (null === $this->resourceAccessChecker || null === $resourceClass || '' === $resourceClass) {
            return OperationSecurityDecision::Denied;
        }

        try {
            // `object` is always defined so expressions referencing it
            // evaluate instead of raising an undefined-variable error.
            $granted = $this->resourceAccessChecker->isGranted(
                $resourceClass,
                $expression,
                ['object' => $object]
            );
        } catch (\Throwable) {
            return OperationSecurityDecision::Denied;
        }

        return $granted ? OperationSecurityDecision::Granted : OperationSecurityDecision::Denied;
    }

    private function expressionOf(Operation $operation): string
    {
        return (string) ($operation->getSecurity() ?? '');
    }
}
