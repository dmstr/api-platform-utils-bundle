<?php
// file generated with AI assistance: Claude Code - 2026-11-30 16:47:10 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;

/**
 * Shared grant decision for API Platform operations: may the current token
 * execute a given operation?
 *
 * Used by {@see \Dmstr\ApiPlatformUtils\EventSubscriber\AddHydraOperationsSubscriber}
 * to advertise only the operations the current user may execute, and later by
 * the discovery filters, so all of them decide the same way.
 *
 * The checker stays coupled to the bundle option
 * `hydra_operations.filter_operations_by_security`: when that switch is off,
 * or API Platform's ResourceAccessChecker is not available (no
 * symfony/security-bundle), the checker is inactive and grants every
 * operation. Operations without a `security` expression are always granted.
 *
 * Evaluation errors fail closed: any \Throwable raised while evaluating the
 * security expression denies the operation — the actual request would fail
 * anyway.
 *
 * The switch-free evaluation itself lives in {@see OperationSecurityEvaluator};
 * this class only adds the Hydra switch and its fallbacks.
 */
final class OperationGrantChecker
{
    private readonly OperationSecurityEvaluator $evaluator;

    public function __construct(
        ?ResourceAccessCheckerInterface $resourceAccessChecker = null,
        private readonly bool $filterOperationsBySecurity = true,
    ) {
        // Built internally so the constructor signature and the service
        // definition stay unchanged.
        $this->evaluator = new OperationSecurityEvaluator($resourceAccessChecker);
    }

    /**
     * Filtering is active when the switch is on and an access checker is
     * available.
     */
    public function isActive(): bool
    {
        return $this->filterOperationsBySecurity && $this->evaluator->isAvailable();
    }

    /**
     * An operation is granted when filtering is inactive, when it carries
     * no security expression (default: allowed), or when the expression
     * grants access for the current token. Evaluation errors fail closed
     * (operation denied).
     */
    public function isGranted(Operation $operation, ?object $subject = null): bool
    {
        if (!$this->isActive()) {
            return true;
        }

        if (!$this->evaluator->hasSecurityExpression($operation)) {
            return true;
        }

        // Hydra-specific fallback: an operation without resource class is
        // advertised (the evaluator itself would deny it).
        if (!$operation->getClass()) {
            return true;
        }

        // The subject is passed as `object` whether or not the expression
        // depends on it; evaluation errors deny.
        return $this->evaluator->evaluate($operation, $subject)->isGranted();
    }
}

// - revised 2026-11-30 (delegates to OperationSecurityEvaluator)
