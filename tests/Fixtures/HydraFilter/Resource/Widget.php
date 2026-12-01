<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * Target of the references in {@see Gadget} and {@see Gizmo}: needs
 * `ROLE_REFERENCE` and `ROLE_ADMIN`, so in the `hydra_filter_references`
 * environment the member loses it and the admin keeps it. No user has
 * `ROLE_REFERENCE` in the other environments: removed for every caller.
 */
#[ApiResource(
    operations: [
        new GetCollection(security: "is_granted('ROLE_REFERENCE') and is_granted('ROLE_ADMIN')"),
        new Get(security: "is_granted('ROLE_REFERENCE') and is_granted('ROLE_ADMIN')"),
    ],
)]
class Widget
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
