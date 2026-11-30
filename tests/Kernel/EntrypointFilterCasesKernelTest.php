<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Routing\RouterInterface;

/**
 * Cases of the entrypoint link filter that hold for every format: URL
 * forms, request-dependent rules, worker safety and the switch.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointFilterCasesKernelTest extends EntrypointFilterKernelTestCase
{
    /**
     * @return iterable<string, array{0: string}>
     */
    public static function formats(): iterable
    {
        foreach (array_keys(self::MEDIA_TYPES) as $format) {
            yield $format => [$format];
        }
    }

    #[DataProvider('formats')]
    public function testEntrypointUrlsAreAllFiltered(string $format): void
    {
        $client = self::clientFor();
        $expected = self::linksFor($client, $format, self::ANONYMOUS);
        self::assertArrayNotHasKey('bulletin', $expected);
        self::assertArrayHasKey('notice', $expected);

        $viaApi = self::linksOf($format, self::entrypoint($client, '/api', self::ANONYMOUS, ['HTTP_ACCEPT' => self::MEDIA_TYPES[$format]]));
        self::assertSame($expected, $viaApi);
    }

    #[DataProvider('formats')]
    public function testStatus301OperationIsJudgedByTheUrlApiPlatformLinks(string $format): void
    {
        $client = self::clientFor();

        // Relic: the formats pick the unrestricted 301 operation (HAL,
        // JSON:API) or the admin-only /api/relics (JSON-LD); API Platform
        // links /api/relics in every case, so only the admin sees it
        self::assertArrayNotHasKey('relic', self::linksFor($client, $format, self::MEMBER));
        self::assertStringEndsWith('/api/relics', (string) (self::linksFor($client, $format, self::ADMIN)['relic'] ?? ''));
    }

    #[DataProvider('formats')]
    public function testSeveralGetOperationsOnOnePathMustAllBeGranted(string $format): void
    {
        // Gauge's own operation is unrestricted, GaugeReport's on the same
        // path is admin only
        $links = self::linksFor(self::clientFor(), $format, self::MEMBER);

        self::assertArrayNotHasKey('gauge', $links);
        self::assertArrayNotHasKey('gaugeReport', $links);
    }

    #[DataProvider('formats')]
    public function testAccessControlWithAllowIfIsDecidedForTheRequest(string $format): void
    {
        $client = self::clientFor();

        self::assertArrayNotHasKey('beacon', self::linksFor($client, $format, self::ADMIN));
        $links = self::linksFor($client, $format, self::ANONYMOUS, ['HTTP_HOST' => EntrypointFilterTestKernel::BEACON_HOST]);
        self::assertStringEndsWith('/api/beacons', (string) ($links['beacon'] ?? ''));
    }

    #[DataProvider('formats')]
    public function testSecurityExpressionUsingTheRequestIsDenied(string $format): void
    {
        self::assertArrayNotHasKey('ticket', self::linksFor(self::clientFor(), $format, self::ADMIN));
    }

    #[DataProvider('formats')]
    public function testLinksAreMatchedBelowTheScriptName(string $format): void
    {
        $document = self::entrypoint(self::clientFor(), '/index.php/api/index.' . $format, self::MEMBER, [
            'SCRIPT_NAME' => '/index.php',
            'SCRIPT_FILENAME' => '/index.php',
        ]);
        $links = array_map(static fn (mixed $url): string => (string) parse_url((string) $url, \PHP_URL_PATH), self::linksOf($format, $document));

        self::assertSame('/index.php/api/notices', $links['notice'] ?? null);
        self::assertSame('/index.php/api/bulletins', $links['bulletin'] ?? null);
        self::assertArrayNotHasKey('vault', $links);
    }

    public function testNoStateSurvivesBetweenCallersOfOneKernel(): void
    {
        $client = self::clientFor();
        $client->disableReboot();
        $kernel = $client->getKernel();

        $admin = self::linksFor($client, 'jsonld', self::ADMIN);
        $anonymous = self::linksFor($client, 'jsonld', self::ANONYMOUS);
        $adminAgain = self::linksFor($client, 'jsonld', self::ADMIN);

        self::assertSame($kernel, $client->getKernel());
        self::assertSame(['archive' => '/api/archives', 'notice' => '/api/notices'], $anonymous);
        self::assertSame($admin, $adminAgain);
        self::assertArrayHasKey('vault', $admin);
    }

    public function testSharedRouterContextKeepsTheRequestValues(): void
    {
        $client = self::clientFor();
        $client->disableReboot();

        self::entrypoint($client, '/index.php/api/index.jsonhal', self::ADMIN, [
            'SCRIPT_NAME' => '/index.php',
            'SCRIPT_FILENAME' => '/index.php',
        ]);

        $router = $client->getContainer()->get('router');
        self::assertInstanceOf(RouterInterface::class, $router);
        $context = $router->getContext();
        self::assertSame('/index.php', $context->getBaseUrl());
        self::assertSame('/api/index.jsonhal', $context->getPathInfo());
        self::assertSame('GET', $context->getMethod());
        self::assertSame('localhost', $context->getHost());
    }

    #[DataProvider('formats')]
    public function testFilterSwitchedOffLeavesTheEntrypointUnchanged(string $format): void
    {
        $links = self::linksFor(self::clientFor(EntrypointFilterTestKernel::ENV_FILTER_OFF), $format, self::ANONYMOUS);

        self::assertSame(['archive', 'beacon', 'bulletin', 'dossier', 'entry', 'gauge', 'gaugeReport', 'notice', 'relic', 'ticket', 'vault'], array_keys($links));
    }
}
