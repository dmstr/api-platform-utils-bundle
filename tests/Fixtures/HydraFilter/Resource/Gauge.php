<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * No security expression; `access_control` for `^/api/gauges` has an
 * `allow_if` that depends on the request host and on the token.
 */
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(),
    ],
)]
class Gauge
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
