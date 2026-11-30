<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\EmptyCollectionProvider;

/**
 * Consistent resource behind a `security` expression: the OpenAPI filter
 * lists it for ROLE_ADMIN only, and only ROLE_ADMIN may call it.
 */
#[ApiResource(
    shortName: 'Report',
    operations: [
        new GetCollection(security: "is_granted('ROLE_ADMIN')", provider: EmptyCollectionProvider::class),
    ],
)]
class Report
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
