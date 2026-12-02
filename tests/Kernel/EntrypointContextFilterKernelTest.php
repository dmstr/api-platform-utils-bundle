<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:38:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\JsonLd\ContextBuilder;
use Dmstr\ApiPlatformUtils\JsonLd\EntrypointContextFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;

/**
 * The JSON-LD context of the entrypoint (`/api/contexts/Entrypoint`) holds
 * exactly the resource keys the same caller's JSON-LD entrypoint (`/api`)
 * links, plus the base entries `@vocab` and `hydra`; class contexts stay
 * untouched.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointContextFilterKernelTest extends EntrypointFilterKernelTestCase
{
    private const string CONTEXT = '/api/contexts/Entrypoint';

    /** Base entries of the context that name no resource. */
    private const array BASE_KEYS = ['@vocab', 'hydra'];

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function callers(): iterable
    {
        yield 'anonymous' => [self::ANONYMOUS];
        yield 'member' => [self::MEMBER];
        yield 'admin' => [self::ADMIN];
    }

    #[DataProvider('callers')]
    public function testContextKeysAreTheKeysOfTheCallersJsonLdEntrypoint(string $caller): void
    {
        $client = self::clientFor();
        $context = self::contextFor($client, $caller);
        $links = self::linksFor($client, 'jsonld', $caller);

        self::assertNotSame([], $links);
        self::assertSame(array_keys($links), self::resourceKeysOf($context));
        self::assertSame(self::BASE_KEYS, array_slice(array_keys($context), 0, 2));
        foreach (array_keys($links) as $key) {
            self::assertSame(['@id' => 'Entrypoint/' . $key, '@type' => '@id'], $context[$key]);
        }
    }

    public function testJsonLdNotHalIsTheYardstick(): void
    {
        $client = self::clientFor();

        // Archive: JSON-LD links /api/archives (public), HAL the admin-only
        // /api/hidden-archives
        $anonymous = self::contextFor($client, self::ANONYMOUS);
        self::assertArrayNotHasKey('archive', self::linksFor($client, 'jsonhal', self::ANONYMOUS));
        self::assertArrayHasKey('archive', $anonymous);

        // Dossier: JSON-LD links the admin-only /api/dossiers, HAL the
        // public /api/public-dossiers
        $member = self::contextFor($client, self::MEMBER);
        self::assertArrayHasKey('dossier', self::linksFor($client, 'jsonhal', self::MEMBER));
        self::assertArrayNotHasKey('dossier', $member);

        // Relic: the 301 operation is linked as the admin-only /api/relics
        self::assertArrayNotHasKey('relic', $member);
        self::assertArrayHasKey('relic', self::contextFor($client, self::ADMIN));
    }

    public function testAdminSeesNoKeyForResourcesTheEntrypointNeverLinks(): void
    {
        $client = self::clientFor();
        $unfiltered = self::contextFor(self::clientFor(EntrypointFilterTestKernel::ENV_FILTER_OFF), self::ADMIN);
        $admin = self::contextFor($client, self::ADMIN);

        // item operations only, denied for everyone, API Platform's errors
        foreach (['plaque', 'ticket', 'error', 'constraintViolation'] as $key) {
            self::assertArrayHasKey($key, $unfiltered, $key);
            self::assertArrayNotHasKey($key, $admin, $key);
        }
        self::assertArrayHasKey('vault', $admin);
    }

    #[DataProvider('callers')]
    public function testErrorEntriesVanishForEveryCaller(string $caller): void
    {
        $context = self::contextFor(self::clientFor(), $caller);

        self::assertArrayNotHasKey('error', $context);
        self::assertArrayNotHasKey('constraintViolation', $context);
    }

    public function testContextWithFormatSuffixIsIdentical(): void
    {
        $client = self::clientFor();

        foreach ([self::ANONYMOUS, self::ADMIN] as $caller) {
            self::assertSame(
                self::entrypoint($client, self::CONTEXT, $caller),
                self::entrypoint($client, self::CONTEXT . '.jsonld', $caller),
                $caller,
            );
        }
    }

    public function testLowerCaseShortNameIsNotTheEntrypointContext(): void
    {
        $filtered = self::clientFor();
        $filtered->request('GET', '/api/contexts/entrypoint');
        $status = $filtered->getResponse()->getStatusCode();
        $body = (string) $filtered->getResponse()->getContent();

        $unfiltered = self::clientFor(EntrypointFilterTestKernel::ENV_FILTER_OFF);
        $unfiltered->request('GET', '/api/contexts/entrypoint');

        self::assertSame(404, $status);
        self::assertSame($unfiltered->getResponse()->getStatusCode(), $status);
        self::assertStringNotContainsString('Entrypoint/', $body);
    }

    public function testHeadRequestWorks(): void
    {
        $client = self::clientFor();
        $client->request('HEAD', self::CONTEXT);

        self::assertSame(200, $client->getResponse()->getStatusCode());
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function classContexts(): iterable
    {
        yield 'vault (admin only)' => ['/api/contexts/Vault'];
        yield 'ticket (denied for everyone)' => ['/api/contexts/Ticket'];
        yield 'item only' => ['/api/contexts/Plaque'];
        yield 'error' => ['/api/contexts/Error'];
        yield 'constraint violation list' => ['/api/contexts/ConstraintViolationList'];
    }

    #[DataProvider('classContexts')]
    public function testClassContextsAreUntouched(string $uri): void
    {
        $filtered = self::entrypoint(self::clientFor(), $uri, self::ANONYMOUS);
        $unfiltered = self::entrypoint(self::clientFor(EntrypointFilterTestKernel::ENV_FILTER_OFF), $uri, self::ANONYMOUS);

        self::assertSame($unfiltered, $filtered);
    }

    public function testWithoutSecurityBundleExpressionsFailClosedAsOnTheEntrypoint(): void
    {
        $client = self::clientFor(EntrypointFilterTestKernel::ENV_NO_SECURITY);
        $context = self::contextFor($client, self::ANONYMOUS);

        self::assertSame(array_keys(self::linksFor($client, 'jsonld', self::ANONYMOUS)), self::resourceKeysOf($context));
        self::assertSame(['archive', 'beacon', 'notice', 'vault'], self::resourceKeysOf($context));
        self::assertSame(self::BASE_KEYS, array_slice(array_keys($context), 0, 2));
    }

    public function testNoStateSurvivesBetweenCallersOfOneKernel(): void
    {
        $client = self::clientFor();
        $client->disableReboot();
        $kernel = $client->getKernel();

        $admin = self::contextFor($client, self::ADMIN);
        $anonymous = self::contextFor($client, self::ANONYMOUS);
        $adminAgain = self::contextFor($client, self::ADMIN);

        self::assertSame($kernel, $client->getKernel());
        self::assertSame(['archive', 'notice'], self::resourceKeysOf($anonymous));
        self::assertSame($admin, $adminAgain);
        self::assertArrayHasKey('vault', $admin);
    }

    public function testDecoratorIsRegisteredWithTheFilterOn(): void
    {
        $client = self::clientFor();

        self::assertInstanceOf(EntrypointContextFilter::class, $client->getContainer()->get('api_platform.jsonld.context_builder'));
    }

    public function testFilterSwitchedOffLeavesTheContextUnchanged(): void
    {
        $client = self::clientFor(EntrypointFilterTestKernel::ENV_FILTER_OFF);
        $builder = $client->getContainer()->get('api_platform.jsonld.context_builder');
        self::assertInstanceOf(ContextBuilder::class, $builder);

        $context = self::contextFor($client, self::ANONYMOUS);

        self::assertSame($builder->getEntrypointContext(), $context);
        self::assertArrayHasKey('error', $context);
        self::assertArrayHasKey('bulletin', $context);
        self::assertArrayHasKey('plaque', $context);
    }

    /**
     * The decoded `@context` of `/api/contexts/Entrypoint` as `$caller`.
     *
     * @return array<string, mixed>
     */
    private static function contextFor(KernelBrowser $client, string $caller): array
    {
        $document = self::entrypoint($client, self::CONTEXT, $caller);
        self::assertSame(['@context'], array_keys($document));
        self::assertIsArray($document['@context']);

        return $document['@context'];
    }

    /**
     * Keys of a context that name a resource, sorted.
     *
     * @param array<string, mixed> $context
     *
     * @return list<string>
     */
    private static function resourceKeysOf(array $context): array
    {
        $keys = array_values(array_filter(
            array_map('strval', array_keys($context)),
            static fn (string $key): bool => !str_starts_with($key, '@') && !\in_array($key, self::BASE_KEYS, true),
        ));
        sort($keys);

        return $keys;
    }
}
