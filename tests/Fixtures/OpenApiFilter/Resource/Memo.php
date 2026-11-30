<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProcessor;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Expressions the filter cannot decide by evaluation:
 *
 * - GET item references `object`, PATCH references `previous_object`:
 *   object-dependent, `openapi.show_object_dependent_operations` decides;
 * - GET collection uses the `request` variable and POST an unknown
 *   variable: neither parses with the variables the filter knows, so both
 *   are hidden for every caller.
 *
 * The GET item expression is granted whenever an object is given: when
 * Swagger UI renders the HTML page for it, API Platform evaluates it with
 * the OpenAPI document as `object`.
 */
#[ApiResource(
    operations: [
        new GetCollection(security: "request.getMethod() == 'GET'"),
        new Post(security: 'unknown_variable == 1'),
        new Get(security: 'object != null'),
        new Patch(security: 'previous_object != null'),
    ],
    provider: FixtureProvider::class,
    processor: FixtureProcessor::class,
)]
class Memo
{
    #[ApiProperty(identifier: true)]
    public string $id = '';

    public ?string $text = null;
}
