<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;

/**
 * Two ApiResources, so two Hydra classes titled `Twin` and two Entrypoint
 * properties `#Entrypoint/twin`. The open one is public; the sealed one
 * has a GET collection for `ROLE_ADMIN` only, so its class has no
 * class-level operations and is found through its property.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/twins/open'),
        new Get(uriTemplate: '/twins/open/{id}'),
    ],
)]
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/twins/sealed', security: "is_granted('ROLE_ADMIN')"),
    ],
)]
class Twin
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
