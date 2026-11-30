<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * Which documented operations the OpenAPI guard calls. Pure, no HTTP.
 *
 * Reading methods (GET, HEAD) are safe to call; by default only GET is.
 * Writing methods (POST, PUT, PATCH, DELETE) are never called unless they
 * are listed in `$writingMethods`. OPTIONS and TRACE are never called.
 *
 * Exclusions are `METHOD /path/template` strings exactly as the document
 * lists the path, e.g. `GET /api/things/{id}`; the method may be `*` for
 * every method of the path.
 */
final class OperationSelection
{
    public const array READING_METHODS = ['GET', 'HEAD'];
    public const array WRITING_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    /** @var list<string> */
    private readonly array $methods;

    /** @var array<string, true> */
    private readonly array $exclusions;

    /**
     * @param list<string> $readingMethods subset of {@see self::READING_METHODS}
     * @param list<string> $writingMethods subset of {@see self::WRITING_METHODS}; empty = no writing call
     * @param list<string> $exclusions     `METHOD /path/template` or `* /path/template`
     *
     * @throws \InvalidArgumentException on a method in the wrong list or a malformed exclusion
     */
    public function __construct(
        array $readingMethods = ['GET'],
        array $writingMethods = [],
        array $exclusions = [],
    ) {
        $readingMethods = array_map('strtoupper', $readingMethods);
        $writingMethods = array_map('strtoupper', $writingMethods);
        foreach ($readingMethods as $method) {
            if (!\in_array($method, self::READING_METHODS, true)) {
                throw new \InvalidArgumentException(\sprintf('"%s" is no reading method (allowed: %s); writing methods need the explicit writing opt-in.', $method, implode(', ', self::READING_METHODS)));
            }
        }
        foreach ($writingMethods as $method) {
            if (!\in_array($method, self::WRITING_METHODS, true)) {
                throw new \InvalidArgumentException(\sprintf('"%s" is no writing method (allowed: %s).', $method, implode(', ', self::WRITING_METHODS)));
            }
        }
        $this->methods = array_values(array_unique([...$readingMethods, ...$writingMethods]));

        $normalised = [];
        foreach ($exclusions as $exclusion) {
            if (1 !== preg_match('/^(\*|[A-Za-z]+) (\/\S*)$/', $exclusion, $match)) {
                throw new \InvalidArgumentException(\sprintf('Exclusion "%s" is not of the form "METHOD /path/template".', $exclusion));
            }
            $normalised[strtoupper($match[1]) . ' ' . $match[2]] = true;
        }
        $this->exclusions = $normalised;
    }

    public function selects(DocumentedOperation $operation): bool
    {
        return \in_array($operation->method, $this->methods, true) && !$this->isExcluded($operation);
    }

    public function isExcluded(DocumentedOperation $operation): bool
    {
        return isset($this->exclusions[$operation->key()]) || isset($this->exclusions['* ' . $operation->path]);
    }
}
