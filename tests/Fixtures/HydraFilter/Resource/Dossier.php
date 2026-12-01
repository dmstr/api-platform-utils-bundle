<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * Its only operation is object-dependent: listed by default, gone (and
 * the class with it) with `show_object_dependent_operations: false`.
 */
#[ApiResource(
    operations: [
        new Get(security: "is_granted('ROLE_ADMIN') or object.id == 'mine'"),
    ],
)]
class Dossier
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
