<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:05:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EmptyObject;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * A resource with every kind of array property the empty-object normalizer
 * has to tell apart. All of them are empty by default.
 */
#[ApiResource(operations: [
    new Get(uriTemplate: '/preferences/{id}', provider: PreferenceProvider::class),
    new GetCollection(uriTemplate: '/preferences', provider: PreferenceProvider::class),
])]
final class Preference
{
    #[ApiProperty(identifier: true)]
    public string $id = 'empty';

    /**
     * A map by an explicit schema.
     *
     * @var array<string, string>
     */
    #[ApiProperty(schema: ['type' => 'object', 'additionalProperties' => ['type' => 'string']])]
    public array $settings = [];

    /**
     * A map by an explicit schema, with a nested map and a nested list.
     *
     * @var array<string, mixed>
     */
    #[ApiProperty(schema: [
        'type' => 'object',
        'properties' => [
            'limits' => ['type' => 'object'],
            'labels' => ['type' => 'array', 'items' => ['type' => 'string']],
        ],
    ])]
    public array $profile = ['limits' => [], 'labels' => []];

    /**
     * A nullable map.
     *
     * @var array<string, mixed>|null
     */
    #[ApiProperty(schema: ['type' => ['object', 'null']])]
    public ?array $extra = [];

    /**
     * A list: stays `[]`.
     *
     * @var list<string>
     */
    public array $tags = [];

    /** An embedded resource, normalised on its own. */
    #[ApiProperty(readableLink: true)]
    public ?Preference $parent = null;
}
