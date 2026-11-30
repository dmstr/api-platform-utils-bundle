<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Resource with a `routePrefix`: its paths are `/api/admin/consoles…`.
 * The collection's own expression allows everyone, the item has none, but
 * the kernel's `access_control` restricts `^/api/admin` to `ROLE_ADMIN`.
 */
#[ApiResource(
    routePrefix: '/admin',
    operations: [
        new GetCollection(security: "is_granted('PUBLIC_ACCESS')"),
        new Get(),
    ],
    provider: FixtureProvider::class,
)]
class Console
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
