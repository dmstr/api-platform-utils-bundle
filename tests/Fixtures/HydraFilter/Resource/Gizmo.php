<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * Its type is {@see Widget}, so its Hydra class is a `subClassOf` Widget.
 * Visible with `ROLE_REFERENCE`, which only the `hydra_filter_references`
 * environment hands out; removed for every caller in the other
 * environments.
 */
#[ApiResource(
    types: ['#Widget'],
    operations: [
        new Get(security: "is_granted('ROLE_REFERENCE')"),
    ],
)]
class Gizmo
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
