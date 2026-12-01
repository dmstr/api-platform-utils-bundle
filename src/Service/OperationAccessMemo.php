<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:42 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

/**
 * Decisions of {@see OperationAccessDecider} for ONE caller in ONE request,
 * by decision key (e.g. `security:<class>\n<expression>`,
 * `access_control:rule:<index>`).
 *
 * The caller creates it, passes it to every decider call of the same
 * request and drops it afterwards: operations that share an expression or
 * an access rule are then decided once. Its keys do not identify the
 * caller, so it must never be kept across requests or shared between
 * callers; the decider itself keeps no per-caller state.
 */
final class OperationAccessMemo
{
    /** @var array<string, bool> */
    private array $decisions = [];

    public function has(string $key): bool
    {
        return \array_key_exists($key, $this->decisions);
    }

    /**
     * False for an unknown key (fail closed).
     */
    public function get(string $key): bool
    {
        return $this->decisions[$key] ?? false;
    }

    public function set(string $key, bool $granted): void
    {
        $this->decisions[$key] = $granted;
    }

    /**
     * @return array<string, bool> in the order the decisions were made
     */
    public function all(): array
    {
        return $this->decisions;
    }
}
