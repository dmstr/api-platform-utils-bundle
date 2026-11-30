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
 */
final class OperationGrantChecker
{
    public function __construct(
        private readonly ?ResourceAccessCheckerInterface $resourceAccessChecker = null,
        private readonly bool $filterOperationsBySecurity = true,
    ) {
    }

    /**
     * Filtering is active when the switch is on and an access checker is
     * available.
     */
    public function isActive(): bool
    {
        return $this->filterOperationsBySecurity && null !== $this->resourceAccessChecker;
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

        $security = $operation->getSecurity();
        if (null === $security || '' === (string) $security) {
            return true;
        }

        $resourceClass = $operation->getClass();
        if (!$resourceClass) {
            return true;
        }

        try {
            // `object` is always defined (null on collections / when the
            // loaded entity is not resolvable) so expressions referencing it
            // evaluate instead of raising an undefined-variable error.
            return $this->resourceAccessChecker->isGranted(
                $resourceClass,
                (string) $security,
                ['object' => $subject]
            );
        } catch (\Throwable) {
            return false;
        }
    }
}
