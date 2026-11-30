<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * One path + method of an OpenAPI document, as seen by the OpenAPI guard.
 */
final readonly class DocumentedOperation
{
    public string $method;

    /**
     * @param string       $method              HTTP method, normalised to upper case
     * @param string       $path                path template as documented, e.g. `/api/things/{id}`
     * @param list<string> $pathParameters      names of the `in: path` parameters
     * @param list<string> $requestContentTypes media types of the documented request body, in document order
     */
    public function __construct(
        string $method,
        public string $path,
        public ?string $operationId = null,
        public array $pathParameters = [],
        public array $requestContentTypes = [],
    ) {
        $this->method = strtoupper($method);
    }

    /**
     * `METHOD /path/template`, the format of exclusions and report lines.
     */
    public function key(): string
    {
        return $this->method . ' ' . $this->path;
    }
}
