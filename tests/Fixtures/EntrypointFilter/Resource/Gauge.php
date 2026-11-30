<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EntrypointFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Shares the path `/gauges` with {@see GaugeReport}: its own operation is
 * unrestricted, but the link is shown only if both GET operations are.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/gauges', name: 'gauges_open'),
    ],
    provider: FixtureProvider::class,
)]
class Gauge
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
