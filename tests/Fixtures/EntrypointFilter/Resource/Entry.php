<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Link;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * `/entries` is admin only; the unrestricted sub-resource collection under
 * a notice has URI variables, so JSON:API skips it and links `/entries`.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/entries', security: "is_granted('ROLE_ADMIN')"),
        new GetCollection(uriTemplate: '/notices/{noticeId}/entries', name: 'notice_entries', uriVariables: ['noticeId' => new Link(fromClass: Notice::class)]),
    ],
    provider: FixtureProvider::class,
)]
class Entry
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
