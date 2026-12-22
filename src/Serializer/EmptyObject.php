<?php
// file generated with AI assistance: Claude Code - 2026-12-22 00:30:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Serializer;

/**
 * An empty JSON object in normalised data: `json_encode()` writes it as `{}`.
 *
 * A type of its own, not a plain `\ArrayObject`, because normalised data of
 * an embedded resource passes through the Serializer again when its parent
 * is normalised, and the Serializer turns an empty `\ArrayObject` back into
 * `[]` unless `preserve_empty_objects` is set, a context switch that also
 * changes empty collections. {@see EmptyObjectPassThroughNormalizer} keeps
 * this type as it is instead.
 *
 * @extends \ArrayObject<never, never>
 */
final class EmptyObject extends \ArrayObject
{
    public function __construct()
    {
        parent::__construct();
    }
}
