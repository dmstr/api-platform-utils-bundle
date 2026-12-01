<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * The unrestricted last collection operation answers with status 301: API
 * Platform then links the default collection operation `/relics`, which
 * is admin only, in every format.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/relics', security: "is_granted('ROLE_ADMIN')"),
        new GetCollection(uriTemplate: '/moved-relics', name: 'relics_moved', status: 301),
    ],
    provider: FixtureProvider::class,
)]
class Relic
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
