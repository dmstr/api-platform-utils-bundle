<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Post;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProcessor;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;

/**
 * Public resource. Reading needs nothing. On the item path GET (no
 * expression) and DELETE (`ROLE_ADMIN`) are decided independently. POST
 * allows every authenticated caller by its own expression, but the
 * kernel's `access_control` restricts POST on `/api/pamphlets` to
 * `ROLE_ADMIN`.
 *
 * The reading operations carry the API Platform tag {@see self::TAG}, so
 * `?filter_tags[]=brochure` selects them.
 */
#[ApiResource(
    operations: [
        new GetCollection(openapi: new OpenApiOperation(extensionProperties: ['x-apiplatform-tag' => [self::TAG]])),
        new Post(security: "is_granted('IS_AUTHENTICATED')"),
        new Get(openapi: new OpenApiOperation(extensionProperties: ['x-apiplatform-tag' => [self::TAG]])),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
    ],
    provider: FixtureProvider::class,
    processor: FixtureProcessor::class,
)]
class Pamphlet
{
    public const string TAG = 'brochure';

    #[ApiProperty(identifier: true)]
    public string $id = '';

    public ?string $title = null;

    public ?Stamp $stamp = null;
}
