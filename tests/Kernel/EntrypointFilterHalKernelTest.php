<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * HAL entrypoint: the last collection operation of each resource is
 * linked (no `hideHydraOperation` check), relative to the host.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointFilterHalKernelTest extends EntrypointFilterKernelTestCase
{
    private const string FORMAT = 'jsonhal';

    /**
     * @return iterable<string, array{0: string, 1: array<string, string>}>
     */
    public static function linksPerCaller(): iterable
    {
        yield 'anonymous' => [self::ANONYMOUS, [
            'dossier' => '/api/public-dossiers',
            'notice' => '/api/notices',
        ]];
        yield 'member' => [self::MEMBER, [
            'bulletin' => '/api/bulletins',
            'dossier' => '/api/public-dossiers',
            'notice' => '/api/notices',
        ]];
        yield 'admin' => [self::ADMIN, [
            'archive' => '/api/hidden-archives',
            'bulletin' => '/api/bulletins',
            'dossier' => '/api/public-dossiers',
            'entry' => '/api/entries',
            'gauge' => '/api/gauges',
            'gaugeReport' => '/api/gauges',
            'notice' => '/api/notices',
            'relic' => '/api/relics',
            'vault' => '/api/vaults',
        ]];
    }

    /**
     * @param array<string, string> $expected
     */
    #[DataProvider('linksPerCaller')]
    public function testShowsOnlyTheLinksTheCallerMayFollow(string $caller, array $expected): void
    {
        self::assertSame($expected, self::linksFor(self::clientFor(), self::FORMAT, $caller));
    }

    public function testKeepsSelf(): void
    {
        $document = self::entrypoint(self::clientFor(), '/api/index.jsonhal', self::ANONYMOUS);

        self::assertSame(['self' => ['href' => '/api']], self::frameOf(self::FORMAT, $document));
    }

    public function testLastCollectionOperationDecidesEvenWhenHiddenFromHydra(): void
    {
        $client = self::clientFor();

        // Archive: HAL links the last, Hydra-hidden, admin-only operation;
        // the first one (/api/archives) is allowed, but HAL does not fall
        // back to it
        self::assertArrayNotHasKey('archive', self::linksFor($client, self::FORMAT, self::MEMBER));
        self::assertSame('/api/archives', self::linksFor($client, 'jsonld', self::MEMBER)['archive'] ?? null);
        self::assertSame('/api/hidden-archives', self::linksFor($client, self::FORMAT, self::ADMIN)['archive'] ?? null);
    }

    public function testAllowedLastCollectionOperationIsLinkedAlthoughTheFirstIsDenied(): void
    {
        // Dossier: the first operation is admin only, the last is not
        self::assertSame('/api/public-dossiers', self::linksFor(self::clientFor(), self::FORMAT, self::ANONYMOUS)['dossier'] ?? null);
    }
}
