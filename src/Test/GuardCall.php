<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * One request the OpenAPI guard made, and its response status.
 */
final readonly class GuardCall
{
    /**
     * @param string $caller name of the caller as configured by the app
     * @param string $method HTTP method, upper case
     * @param string $path   documented path template
     * @param string $uri    requested URI, placeholders filled
     */
    public function __construct(
        public string $caller,
        public string $method,
        public string $path,
        public string $uri,
        public int $status,
    ) {
    }

    public function key(): string
    {
        return $this->method . ' ' . $this->path;
    }
}
