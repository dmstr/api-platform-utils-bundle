<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

/**
 * Provider of all OpenAPI filter fixture resources: collections are empty,
 * every item exists, its identifiers taken from the URI variables.
 *
 * @implements ProviderInterface<object>
 */
final class FixtureProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if ($operation instanceof CollectionOperationInterface) {
            return [];
        }

        $class = (string) $operation->getClass();
        $item = new $class();
        foreach ($uriVariables as $name => $value) {
            if (property_exists($item, (string) $name)) {
                $item->{$name} = \is_int($item->{$name}) ? (int) $value : (string) $value;
            }
        }

        return $item;
    }
}
