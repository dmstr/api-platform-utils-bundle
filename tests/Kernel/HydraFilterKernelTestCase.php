<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base of the kernel tests that run the Hydra documentation filter end to
 * end on {@see HydraFilterTestKernel}: real firewall, real
 * `access_control`, real ExpressionLanguage, real HTTP requests.
 */
abstract class HydraFilterKernelTestCase extends WebTestCase
{
    public const string ANONYMOUS = 'anonymous';

    protected static function getKernelClass(): string
    {
        return HydraFilterTestKernel::class;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        self::ensureKernelShutdown();
    }

    protected static function clientFor(string $environment = HydraFilterTestKernel::ENV_FILTER): KernelBrowser
    {
        self::ensureKernelShutdown();

        return static::createClient(['environment' => $environment, 'debug' => true]);
    }

    /**
     * @param array<string, string> $server
     */
    protected static function request(KernelBrowser $client, string $caller, string $uri = '/api/docs.jsonld', array $server = [], string $method = 'GET'): Response
    {
        $credentials = self::ANONYMOUS === $caller ? [] : ['PHP_AUTH_USER' => $caller, 'PHP_AUTH_PW' => $caller];
        $client->request($method, $uri, [], [], $credentials + ['HTTP_ACCEPT' => 'application/ld+json'] + $server);

        return $client->getResponse();
    }

    /**
     * The Hydra documentation as `$caller`, decoded.
     *
     * @param array<string, string> $server
     *
     * @return array<string, mixed>
     */
    protected static function documentFor(KernelBrowser $client, string $caller, string $uri = '/api/docs.jsonld', array $server = []): array
    {
        $response = self::request($client, $caller, $uri, $server);
        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
        self::assertStringStartsWith('application/ld+json', (string) $response->headers->get('Content-Type'));

        $document = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);

        return $document;
    }

    /**
     * `hydra:title` of every class, in document order (duplicates kept).
     *
     * @param array<string, mixed> $document
     *
     * @return list<string>
     */
    protected static function classTitles(array $document): array
    {
        return array_map(static fn (array $class): string => (string) ($class['hydra:title'] ?? ''), $document['hydra:supportedClass']);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return list<array<string, mixed>> every class titled `$title`, in document order
     */
    protected static function classes(array $document, string $title): array
    {
        return array_values(array_filter(
            $document['hydra:supportedClass'],
            static fn (array $class): bool => $title === ($class['hydra:title'] ?? null),
        ));
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array<string, mixed>|null the only class titled `$title`, null when absent
     */
    protected static function classOf(array $document, string $title): ?array
    {
        $classes = self::classes($document, $title);
        self::assertLessThanOrEqual(1, \count($classes), $title);

        return $classes[0] ?? null;
    }

    /**
     * `"METHOD url"` of a list of documented operations.
     *
     * @param list<array<string, mixed>> $operations
     *
     * @return list<string>
     */
    protected static function operationKeys(array $operations): array
    {
        return array_map(
            static fn (array $op): string => ($op['hydra:method'] ?? '?') . ' ' . ($op['@id'] ?? $op['hydra:uriTemplate'] ?? '?'),
            $operations,
        );
    }

    /**
     * `"METHOD url"` of the class-level operations of the only class
     * titled `$title`; null when the class is absent.
     *
     * @param array<string, mixed> $document
     *
     * @return list<string>|null
     */
    protected static function classOperations(array $document, string $title): ?array
    {
        $class = self::classOf($document, $title);

        return null === $class ? null : self::operationKeys($class['hydra:supportedOperation'] ?? []);
    }

    /**
     * `"METHOD url"` of the operations of each Entrypoint property, keyed
     * by the property @id; a repeated @id gets `#2`, `#3`, ...
     *
     * @param array<string, mixed> $document
     *
     * @return array<string, list<string>>
     */
    protected static function entrypointProperties(array $document): array
    {
        $out = [];
        foreach (self::classOf($document, 'Entrypoint')['hydra:supportedProperty'] ?? [] as $property) {
            $id = (string) $property['hydra:property']['@id'];
            $key = $id;
            for ($n = 2; isset($out[$key]); ++$n) {
                $key = $id . '#' . $n;
            }
            $out[$key] = self::operationKeys($property['hydra:property']['hydra:supportedOperation'] ?? []);
        }

        return $out;
    }
}
