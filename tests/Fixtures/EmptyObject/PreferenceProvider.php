<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:05:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\EmptyObject;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;

/**
 * Serves the preferences `empty` (all arrays empty, with an equally empty
 * embedded parent) and `filled`, and one empty {@see Summary}.
 *
 * @implements ProviderInterface<Preference|Summary>
 */
final class PreferenceProvider implements ProviderInterface
{
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        if (Summary::class === $operation->getClass()) {
            return [new Summary()];
        }

        $parent = new Preference();
        $parent->id = 'parent';

        $empty = new Preference();
        $empty->parent = $parent;

        $filled = new Preference();
        $filled->id = 'filled';
        $filled->settings = ['theme' => 'dark'];
        $filled->profile = ['limits' => ['max' => 3], 'labels' => ['a']];
        $filled->extra = null;
        $filled->tags = ['x'];

        if ($operation instanceof CollectionOperationInterface) {
            return [$empty, $filled];
        }

        return match ($uriVariables['id'] ?? null) {
            'empty' => $empty,
            'filled' => $filled,
            default => null,
        };
    }
}
