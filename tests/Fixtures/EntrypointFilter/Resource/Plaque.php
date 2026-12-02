<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:38:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Item operation only, no restriction: no format links it on the
 * entrypoint, so the entrypoint context has no key for it either, while
 * API Platform's unfiltered context lists it.
 */
#[ApiResource(
    operations: [
        new Get(uriTemplate: '/plaques/{id}'),
    ],
    provider: FixtureProvider::class,
)]
class Plaque
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
