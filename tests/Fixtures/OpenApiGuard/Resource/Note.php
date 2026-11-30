<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\NoteProcessor;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\NoteProvider;

/**
 * Consistent resource: reading is public, writing needs ROLE_USER and is
 * hidden from anonymous callers by the OpenAPI filter. Only `n1` exists,
 * so the guard's dummy id answers 404.
 */
#[ApiResource(
    shortName: 'Note',
    operations: [
        new GetCollection(provider: NoteProvider::class),
        new Get(provider: NoteProvider::class),
        new Post(security: "is_granted('ROLE_USER')", processor: NoteProcessor::class),
    ],
)]
class Note
{
    #[ApiProperty(identifier: true)]
    public string $id = '';

    public ?string $title = null;
}
