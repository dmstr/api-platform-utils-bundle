<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi;

use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidatorInterface;

/**
 * A foreign service that drops the OpenAPI documents after a state change;
 * registered with autowiring only, so it proves that the interface is
 * autowirable in every configuration.
 */
final class InvalidatorConsumer
{
    public function __construct(public readonly OpenApiDocumentInvalidatorInterface $invalidator)
    {
    }

    public function stateChanged(): void
    {
        $this->invalidator->invalidate();
    }
}
