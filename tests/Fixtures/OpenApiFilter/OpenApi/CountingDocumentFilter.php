<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi;

use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;

/**
 * The bundle's document filter, counting its calls in {@see self::$builds}:
 * each call is one build of a filtered document, so a cache hit leaves the
 * counter unchanged.
 */
final class CountingDocumentFilter extends OpenApiDocumentFilter
{
    public static int $builds = 0;

    public function filter(OpenApi $document, GrantSet $grantSet): OpenApi
    {
        ++self::$builds;

        return parent::filter($document, $grantSet);
    }
}
