<?php
// file generated with AI assistance: Claude Code - 2026-12-22 01:20:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EmptyObject;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;

/**
 * A resource with a collection operation only: without an item operation
 * the schema factory has no item definition to offer unless it is asked for
 * the class itself.
 */
#[ApiResource(operations: [
    new GetCollection(uriTemplate: '/summaries', provider: PreferenceProvider::class),
])]
final class Summary
{
    #[ApiProperty(identifier: true)]
    public string $id = 'summary';

    /** @var array<string, int> */
    #[ApiProperty(schema: ['type' => 'object'])]
    public array $counts = [];
}
