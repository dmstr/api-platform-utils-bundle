<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:24:40 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Hydra;

/**
 * Outcome of {@see HydraDocumentationFilter::filter()} for one caller: the
 * filtered document and the classes it no longer contains.
 *
 * `$removedClasses` is the single place that knows which classes were
 * removed. References to them elsewhere in the document (`range`,
 * `hydra:returns`, `hydra:expects`, `subClassOf`) are left as they are;
 * a clean-up of those references starts from this list.
 */
final class HydraDocumentationFilterResult
{
    /**
     * @param array<mixed>                                  $document       the filtered document, ready to be encoded
     * @param list<array{id: string|null, shortName: string}> $removedClasses removed classes in document order: their `@id` and `hydra:title` (the resource shortName); two classes may share both
     */
    public function __construct(
        public readonly array $document,
        public readonly array $removedClasses = [],
    ) {
    }
}
