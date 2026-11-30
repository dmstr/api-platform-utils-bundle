<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * Turns a documented path template into a requestable URI by filling every
 * `{placeholder}` with a dummy value. Pure, no HTTP.
 *
 * The value for a placeholder is looked up in this order: exact name in
 * `$byName`, then the first regular expression in `$byPattern` that matches
 * the name, then `$default`. Values are URL-encoded (`rawurlencode`).
 *
 * The default is a syntactically valid UUID v4 that no fixture is expected
 * to use, so item operations usually answer 404 — which the guard does not
 * count as a violation. Map names to existing ids (`['id' => '…']`) to reach
 * real items, or to a non-UUID value where routes require another format.
 */
final class PathPlaceholderFiller
{
    public const string DEFAULT_VALUE = '00000000-0000-4000-8000-000000000000';

    /**
     * @param array<string, string> $byName    placeholder name => value
     * @param array<string, string> $byPattern regular expression on the placeholder name => value; first match wins
     */
    public function __construct(
        private readonly array $byName = [],
        private readonly array $byPattern = [],
        private readonly string $default = self::DEFAULT_VALUE,
    ) {
        foreach (array_keys($byPattern) as $pattern) {
            if (false === @preg_match((string) $pattern, '')) {
                throw new \InvalidArgumentException(\sprintf('Invalid placeholder pattern "%s".', $pattern));
            }
        }
    }

    public function fill(string $pathTemplate): string
    {
        return (string) preg_replace_callback(
            '/\{([^{}\/]+)\}/',
            fn (array $match): string => rawurlencode($this->valueFor($match[1])),
            $pathTemplate,
        );
    }

    public function valueFor(string $name): string
    {
        if (\array_key_exists($name, $this->byName)) {
            return $this->byName[$name];
        }
        foreach ($this->byPattern as $pattern => $value) {
            if (1 === preg_match((string) $pattern, $name)) {
                return $value;
            }
        }

        return $this->default;
    }
}
