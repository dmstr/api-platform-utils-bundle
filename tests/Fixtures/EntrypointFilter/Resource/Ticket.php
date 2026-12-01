<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * The `security` expression uses the `request` variable, which the
 * filter cannot evaluate: denied for every caller.
 */
#[ApiResource(
    operations: [
        new GetCollection(security: "request.getMethod() == 'GET'"),
    ],
    provider: FixtureProvider::class,
)]
class Ticket
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
