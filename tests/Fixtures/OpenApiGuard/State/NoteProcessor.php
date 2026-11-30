<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Resource\Note;

/**
 * Records every call in a static list, which survives the kernel reboot
 * KernelBrowser performs between requests. Tests reset it with
 * {@see self::reset()}.
 *
 * @implements ProcessorInterface<Note, Note>
 */
final class NoteProcessor implements ProcessorInterface
{
    /** @var list<string> operation names, one per call */
    public static array $calls = [];

    public static function reset(): void
    {
        self::$calls = [];
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): Note
    {
        self::$calls[] = (string) $operation->getName();

        $note = $data instanceof Note ? $data : new Note();
        $note->id = 'created';

        return $note;
    }
}
