<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Two collection operations: JSON-LD links the first (admin only), HAL
 * and JSON:API the last (`/public-dossiers`, no restriction).
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/dossiers', security: "is_granted('ROLE_ADMIN')"),
        new GetCollection(uriTemplate: '/public-dossiers', name: 'dossiers_public'),
    ],
    provider: FixtureProvider::class,
)]
class Dossier
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
