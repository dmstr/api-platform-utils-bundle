<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:34 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\HttpOperation;

/**
 * The metadata operation a `hydra:supportedOperation` entry was documented
 * from, together with the ApiResource it belongs to (route prefix and other
 * resource-level settings are not always copied onto the operation).
 */
final class DocumentedOperation
{
    public function __construct(
        public readonly ApiResource $resource,
        public readonly HttpOperation $operation,
    ) {
    }
}
