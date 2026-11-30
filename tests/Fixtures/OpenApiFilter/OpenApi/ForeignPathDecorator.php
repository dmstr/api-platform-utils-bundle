<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;

/**
 * An app's own decorator of `api_platform.openapi.factory`, registered at
 * {@see self::DECORATION_PRIORITY} like a JWT decorator: it adds a security
 * scheme, a global `security` requirement and two paths that have no API
 * Platform operation behind them, which only `access_control` can decide.
 *
 * Every call is counted in {@see self::$builds}: each call is one build of
 * the unfiltered document.
 */
final class ForeignPathDecorator implements OpenApiFactoryInterface
{
    public const int DECORATION_PRIORITY = -10;

    public const string SCHEME = 'FixtureBearer';
    public const string PUBLIC_PATH = '/api/foreign/status';
    public const string PRIVATE_PATH = '/api/foreign/private';

    public static int $builds = 0;

    public function __construct(private readonly OpenApiFactoryInterface $decorated)
    {
    }

    public function __invoke(array $context = []): OpenApi
    {
        ++self::$builds;

        $openApi = ($this->decorated)($context);

        $schemes = $openApi->getComponents()->getSecuritySchemes() ?? new \ArrayObject();
        $schemes[self::SCHEME] = new \ArrayObject(['type' => 'http', 'scheme' => 'bearer', 'bearerFormat' => 'JWT']);
        $openApi = $openApi
            ->withComponents($openApi->getComponents()->withSecuritySchemes($schemes))
            ->withSecurity([[self::SCHEME => []]]);

        $paths = $openApi->getPaths();
        $paths->addPath(self::PUBLIC_PATH, (new PathItem())->withGet(new Operation(operationId: 'foreignStatus', tags: ['Foreign'], summary: 'Foreign status')));
        $paths->addPath(self::PRIVATE_PATH, (new PathItem())->withGet(new Operation(operationId: 'foreignPrivate', tags: ['Foreign'], summary: 'Foreign private')));

        return $openApi;
    }
}
