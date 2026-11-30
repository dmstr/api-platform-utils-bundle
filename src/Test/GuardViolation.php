<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * A call the OpenAPI guard judged a violation.
 */
final readonly class GuardViolation
{
    /**
     * @param string $detail short error text from the response body, if any
     */
    public function __construct(
        public ViolationKind $kind,
        public GuardCall $call,
        public string $detail = '',
    ) {
    }

    public function describe(): string
    {
        $line = \sprintf(
            '[%s] %s: %s -> %d',
            $this->kind->value,
            $this->call->caller,
            $this->call->key(),
            $this->call->status,
        );
        if ($this->call->uri !== $this->call->path) {
            $line .= ' (requested ' . $this->call->uri . ')';
        }
        if ('' !== $this->detail) {
            $line .= ': ' . $this->detail;
        }

        return $line;
    }
}
