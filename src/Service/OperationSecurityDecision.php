<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:47:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

/**
 * Result of {@see OperationSecurityEvaluator::evaluate()}.
 */
enum OperationSecurityDecision: string
{
    /** The operation carries no security expression, or it grants access. */
    case Granted = 'granted';

    /** The expression denies access, or it could not be evaluated (fail closed). */
    case Denied = 'denied';

    public function isGranted(): bool
    {
        return self::Granted === $this;
    }
}
