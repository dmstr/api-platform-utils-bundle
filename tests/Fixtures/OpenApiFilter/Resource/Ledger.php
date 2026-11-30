<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Resource with custom URI templates and a composite identifier, so the
 * filter's path mapping is checked against paths API Platform does not
 * derive from the short name.
 */
#[ApiResource(
    operations: [
        new GetCollection(uriTemplate: '/ledger-overview'),
        new Get(uriTemplate: '/ledgers/{code}/years/{year}', uriVariables: ['code', 'year']),
    ],
    provider: FixtureProvider::class,
)]
class Ledger
{
    #[ApiProperty(identifier: true)]
    public string $code = '';

    #[ApiProperty(identifier: true)]
    public int $year = 0;
}
