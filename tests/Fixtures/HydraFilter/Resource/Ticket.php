<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;

/**
 * Mixed visibility: the item GET is public, the GET collection and DELETE
 * need `ROLE_ADMIN`, POST needs an authenticated caller. A member sees the
 * Entrypoint property with POST only, an anonymous caller none, but the
 * class with its item GET.
 */
#[ApiResource(
    operations: [
        new Get(),
        new GetCollection(security: "is_granted('ROLE_ADMIN')"),
        new Post(security: "is_granted('IS_AUTHENTICATED_FULLY')"),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
)]
class Ticket
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
