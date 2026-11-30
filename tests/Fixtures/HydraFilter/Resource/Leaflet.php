<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;

/**
 * Operations left out of the OpenAPI document (`openapi: false`) are still
 * documented in Hydra and judged like any other: the public one stays,
 * the admin one is hidden from everybody else.
 */
#[ApiResource(
    operations: [
        new Get(uriTemplate: '/leaflets/{id}', openapi: false),
        new Get(uriTemplate: '/leaflets/{id}/secret', openapi: false, security: "is_granted('ROLE_ADMIN')"),
    ],
)]
class Leaflet
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
