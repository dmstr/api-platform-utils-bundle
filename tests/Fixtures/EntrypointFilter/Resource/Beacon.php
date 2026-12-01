<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * No `security`; an `allow_if` rule of `access_control` grants it only
 * for requests to the host `beacon.example`.
 */
#[ApiResource(
    operations: [
        new GetCollection(),
    ],
    provider: FixtureProvider::class,
)]
class Beacon
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
