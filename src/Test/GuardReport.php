<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * Result of an OpenAPI guard run: every call made, every violation, and
 * the callers that could not read the document at all (401/403 on the
 * document URL, nothing documented for them, so nothing to check).
 */
final class GuardReport
{
    /** @var list<GuardCall> */
    private array $calls = [];

    /** @var list<GuardViolation> */
    private array $violations = [];

    /** @var array<string, int> */
    private array $skippedCallers = [];

    public function addCall(GuardCall $call): void
    {
        $this->calls[] = $call;
    }

    public function addViolation(GuardViolation $violation): void
    {
        $this->violations[] = $violation;
    }

    public function skipCaller(string $caller, int $documentStatus): void
    {
        $this->skippedCallers[$caller] = $documentStatus;
    }

    public function isClean(): bool
    {
        return [] === $this->violations;
    }

    /**
     * @return list<GuardCall> every operation call, in the order made (document fetches are not included)
     */
    public function calls(): array
    {
        return $this->calls;
    }

    /**
     * @return list<GuardViolation>
     */
    public function violations(): array
    {
        return $this->violations;
    }

    /**
     * @return list<GuardViolation>
     */
    public function violationsOfKind(ViolationKind $kind): array
    {
        return array_values(array_filter(
            $this->violations,
            static fn (GuardViolation $violation): bool => $violation->kind === $kind,
        ));
    }

    /**
     * @return array<string, int> caller => status of the document request
     */
    public function skippedCallers(): array
    {
        return $this->skippedCallers;
    }

    /**
     * Status the caller got for `METHOD /path/template`, or null when the
     * guard did not call it (not documented for the caller, not selected,
     * or excluded).
     */
    public function statusOf(string $caller, string $operationKey): ?int
    {
        foreach ($this->calls as $call) {
            if ($call->caller === $caller && $call->key() === $operationKey) {
                return $call->status;
            }
        }

        return null;
    }

    public function failureMessage(): string
    {
        $lines = [\sprintf(
            'OpenAPI guard: %d violation(s) in %d call(s), operations the document lists for a caller that the caller cannot execute:',
            \count($this->violations),
            \count($this->calls),
        )];
        foreach ($this->violations as $violation) {
            $lines[] = '  ' . $violation->describe();
        }

        return implode("\n", $lines);
    }
}
