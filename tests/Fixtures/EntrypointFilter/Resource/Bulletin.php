<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * `security` requires an authenticated caller.
 */
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('IS_AUTHENTICATED_FULLY')"),
    ],
    provider: FixtureProvider::class,
)]
class Bulletin
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
