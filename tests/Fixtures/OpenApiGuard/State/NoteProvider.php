<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Resource\Note;

/**
 * @implements ProviderInterface<Note>
 */
final class NoteProvider implements ProviderInterface
{
    public const string KNOWN_ID = 'n1';

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): object|array|null
    {
        $note = new Note();
        $note->id = self::KNOWN_ID;
        $note->title = 'Known note';

        if ($operation instanceof CollectionOperationInterface) {
            return [$note];
        }

        return self::KNOWN_ID === ($uriVariables['id'] ?? null) ? $note : null;
    }
}
