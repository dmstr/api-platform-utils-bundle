<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

/**
 * @implements ProviderInterface<object>
 */
final class BrokenProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): never
    {
        throw new \RuntimeException('Boiler exploded.');
    }
}
