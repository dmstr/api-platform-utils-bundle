<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * The last collection operation is hidden from Hydra and admin only: JSON-LD
 * links `/archives`, HAL and JSON:API link `/hidden-archives`.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/archives'),
        new GetCollection(uriTemplate: '/hidden-archives', name: 'archives_hidden', hideHydraOperation: true, security: "is_granted('ROLE_ADMIN')"),
    ],
    provider: FixtureProvider::class,
)]
class Archive
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
