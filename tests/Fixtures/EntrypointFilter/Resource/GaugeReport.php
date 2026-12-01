<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Admin-only GET collection on the path of {@see Gauge}.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/gauges', name: 'gauges_report', security: "is_granted('ROLE_ADMIN')"),
    ],
    provider: FixtureProvider::class,
)]
class GaugeReport
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
