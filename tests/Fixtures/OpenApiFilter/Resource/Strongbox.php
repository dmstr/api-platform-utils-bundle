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
 * Admin-only resource, hidden by its own `security` expression. Its short
 * name must not appear anywhere in the document of a caller without
 * `ROLE_ADMIN` (paths, tags, schemas).
 */
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_ADMIN')"),
    ],
    provider: FixtureProvider::class,
)]
class Strongbox
{
    #[ApiProperty(identifier: true)]
    public string $id = '';

    public ?Stamp $stamp = null;

    public ?StrongboxSeal $seal = null;
}
