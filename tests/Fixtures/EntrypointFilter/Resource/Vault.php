<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * No `security`; `access_control` (`^/api/vaults`) requires ROLE_ADMIN.
 */
#[ApiResource(
    operations: [
        new GetCollection(),
    ],
    provider: FixtureProvider::class,
)]
class Vault
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
