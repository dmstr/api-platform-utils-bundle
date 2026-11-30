<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Broken;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\BrokenProvider;

/**
 * Public resource whose provider throws: every caller gets a 500.
 */
#[ApiResource(
    shortName: 'Boiler',
    operations: [
        new GetCollection(provider: BrokenProvider::class),
    ],
)]
class Boiler
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
