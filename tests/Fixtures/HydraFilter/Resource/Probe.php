<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * The item GET's expression uses the `request` variable, which the
 * filter cannot evaluate: hidden for every caller. The collection is
 * public.
 */
#[ApiResource(
    operations: [
        new GetCollection(),
        new Get(security: "request.getMethod() == 'GET'"),
    ],
)]
class Probe
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
