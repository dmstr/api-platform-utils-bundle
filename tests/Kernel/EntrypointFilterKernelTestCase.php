<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Base of the kernel tests of the entrypoint link filter on
 * {@see EntrypointFilterTestKernel}: real firewall, real `access_control`,
 * real HTTP requests to `/api` and `/api/index.<format>`.
 */
abstract class EntrypointFilterKernelTestCase extends WebTestCase
{
    public const string ANONYMOUS = 'anonymous';
    public const string MEMBER = 'member';
    public const string ADMIN = 'admin';

    /** Media type per format. */
    public const array MEDIA_TYPES = [
        'jsonld' => 'application/ld+json',
        'jsonhal' => 'application/hal+json',
        'jsonapi' => 'application/vnd.api+json',
    ];

    protected static function getKernelClass(): string
    {
        return EntrypointFilterTestKernel::class;
    }

    protected static function clientFor(string $environment = EntrypointFilterTestKernel::ENV_FILTER): KernelBrowser
    {
        self::ensureKernelShutdown();

        return static::createClient(['environment' => $environment, 'debug' => true]);
    }

    /**
     * The decoded entrypoint as `$caller`.
     *
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    protected static function entrypoint(KernelBrowser $client, string $uri, string $caller, array $server = []): array
    {
        if (self::ANONYMOUS !== $caller) {
            $server += ['PHP_AUTH_USER' => $caller, 'PHP_AUTH_PW' => $caller];
        }
        $client->request('GET', $uri, [], [], $server);
        $response = $client->getResponse();
        self::assertSame(200, $response->getStatusCode(), $uri . ': ' . $response->getContent());

        $document = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }

    /**
     * The resource links of an entrypoint document, `self` and `@*`
     * excluded, as key => URL, sorted by key.
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    protected static function linksOf(string $format, array $document): array
    {
        $links = match ($format) {
            'jsonld' => array_filter($document, static fn (string $key): bool => !str_starts_with($key, '@'), \ARRAY_FILTER_USE_KEY),
            'jsonhal' => array_map(static fn (array $link): mixed => $link['href'] ?? null, $document['_links'] ?? []),
            'jsonapi' => $document['links'] ?? [],
        };
        unset($links['self']);
        ksort($links);

        return $links;
    }

    /**
     * The links of `/api/index.<format>` as `$caller`.
     *
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    protected static function linksFor(KernelBrowser $client, string $format, string $caller, array $server = []): array
    {
        return self::linksOf($format, self::entrypoint($client, '/api/index.' . $format, $caller, $server));
    }

    /**
     * The members of an entrypoint document that are no resource link.
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>
     */
    protected static function frameOf(string $format, array $document): array
    {
        return match ($format) {
            'jsonld' => array_filter($document, static fn (string $key): bool => str_starts_with($key, '@'), \ARRAY_FILTER_USE_KEY),
            'jsonhal' => ['self' => $document['_links']['self'] ?? null] + array_diff_key($document, ['_links' => true]),
            'jsonapi' => ['self' => $document['links']['self'] ?? null] + array_diff_key($document, ['links' => true]),
        };
    }
}
