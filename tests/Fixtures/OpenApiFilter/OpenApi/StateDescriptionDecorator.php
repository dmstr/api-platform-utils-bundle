<?php
// file generated with AI assistance: Claude Opus 5.5 - 2026-12-21 11:33:41 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi;

use ApiPlatform\OpenApi\Factory\OpenApiFactoryInterface;
use ApiPlatform\OpenApi\OpenApi;

/**
 * A decorator of `api_platform.openapi.factory` below the bundle's
 * filtering factory whose document depends on application state, like a
 * decorator that reads the database: it writes {@see self::$state} into
 * `info.description`. The state is static, so it outlives the kernel
 * reboots of the KernelBrowser and is shared by every kernel of the
 * process, like a database shared by web and worker processes. While it
 * is null the document stays untouched.
 */
final class StateDescriptionDecorator implements OpenApiFactoryInterface
{
    /** inside {@see ForeignPathDecorator}, which counts the builds */
    public const int DECORATION_PRIORITY = -5;

    public static ?string $state = null;

    public function __construct(private readonly OpenApiFactoryInterface $decorated)
    {
    }

    public function __invoke(array $context = []): OpenApi
    {
        $openApi = ($this->decorated)($context);

        return null === self::$state ? $openApi : $openApi->withInfo($openApi->getInfo()->withDescription(self::$state));
    }
}
