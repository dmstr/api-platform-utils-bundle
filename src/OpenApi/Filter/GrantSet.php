<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

/**
 * Immutable set of the access decisions the current token gets for one
 * OpenAPI document, computed by {@see GrantSetResolver} and consumed by
 * {@see OpenApiDocumentFilter}.
 *
 * It has two parts:
 *
 * - the decisions: one boolean per distinct decision key, e.g. one per
 *   distinct (resource class, security expression) pair and one per
 *   `access_control` rule (for request-dependent rules one per
 *   path+method instead). The keys never name the caller;
 * - the lookup tables: for every path+method of the document (and every
 *   webhook name+method) the list of decision keys that must all be
 *   granted. The tables are derived from the document and the
 *   application's configuration, not from the token.
 *
 * {@see hash()} covers the decisions only. Two callers with the same
 * decisions get the same hash, whoever they are, and in which order the
 * decisions were computed does not matter. The lookup tables do not need
 * to be part of the hash: the only caller-dependent part of a table is
 * which `access_control` rule a path+method falls under, and wherever that
 * can differ between callers the key is per path+method and therefore
 * already distinct in the decisions.
 */
final class GrantSet
{
    /** @var array<string, bool> sorted by key */
    private readonly array $decisions;

    /** @var array<string, array<string, list<string>>> path => METHOD => keys */
    private readonly array $pathKeys;

    /** @var array<string, array<string, list<string>>> webhook name => METHOD => keys */
    private readonly array $webhookKeys;

    /**
     * @param array<string, bool>                         $decisions   decision key => granted
     * @param array<string, array<string, list<string>>>  $pathKeys    document path => HTTP method => decision keys that must all be granted (an empty list grants)
     * @param array<string, array<string, list<string>>>  $webhookKeys webhook name => HTTP method => decision keys that must all be granted
     *
     * @throws \InvalidArgumentException when a lookup table names a key that has no decision
     */
    public function __construct(array $decisions = [], array $pathKeys = [], array $webhookKeys = [])
    {
        ksort($decisions, \SORT_STRING);
        $this->decisions = array_map(static fn (mixed $granted): bool => (bool) $granted, $decisions);
        $this->pathKeys = $this->normalizeTable($pathKeys);
        $this->webhookKeys = $this->normalizeTable($webhookKeys);
    }

    /**
     * Stable, order-independent fingerprint of the decisions. Depends on
     * the decision keys and their outcome only, never on the token or user.
     */
    public function hash(): string
    {
        $parts = [];
        foreach ($this->decisions as $key => $granted) {
            $parts[] = [(string) $key, $granted];
        }

        return hash('sha256', json_encode($parts, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<string, bool> decision key => granted, sorted by key
     */
    public function decisions(): array
    {
        return $this->decisions;
    }

    /**
     * Whether the operation at `$path` with `$method` stays in the document.
     *
     * Fails closed: a path+method that the grant set does not know (it was
     * resolved for a different document) is denied.
     */
    public function isGranted(string $path, string $method): bool
    {
        $keys = $this->pathKeys[$path][strtoupper($method)] ?? null;

        return null !== $keys && $this->allGranted($keys);
    }

    /**
     * Whether the webhook operation `$name` with `$method` stays in the
     * document. A webhook the grant set does not know is kept: webhooks
     * without an API Platform operation are left alone (see
     * {@see GrantSetResolver}).
     */
    public function isWebhookGranted(string $name, string $method): bool
    {
        $keys = $this->webhookKeys[$name][strtoupper($method)] ?? null;

        return null === $keys || $this->allGranted($keys);
    }

    /**
     * @param list<string> $keys
     */
    private function allGranted(array $keys): bool
    {
        foreach ($keys as $key) {
            if (true !== ($this->decisions[$key] ?? false)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, array<string, list<string>>> $table
     *
     * @return array<string, array<string, list<string>>>
     */
    private function normalizeTable(array $table): array
    {
        $normalized = [];
        foreach ($table as $name => $methods) {
            foreach ($methods as $method => $keys) {
                foreach ($keys as $key) {
                    if (!\array_key_exists($key, $this->decisions)) {
                        throw new \InvalidArgumentException(\sprintf('Decision key "%s" referenced for "%s %s" has no decision.', $key, $method, $name));
                    }
                }
                $normalized[(string) $name][strtoupper((string) $method)] = array_values(array_unique($keys));
            }
        }

        return $normalized;
    }
}
