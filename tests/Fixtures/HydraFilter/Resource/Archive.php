<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * No security expression; served under `/api/admin/archives`, where
 * `access_control` requires `ROLE_ADMIN`. Judged by `/api/archives` (route
 * prefix lost), it would be public.
 */
#[ApiResource(
    routePrefix: '/admin',
    operations: [
        new GetCollection(),
        new Get(),
    ],
)]
class Archive
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
