<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\Documentation\Entrypoint;
use ApiPlatform\Hydra\Serializer\EntrypointNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\HttpFoundation\Request;

/**
 * The entrypoint link filter without symfony/security-bundle: operations
 * without `security` stay linked, operations with one are dropped (fail
 * closed), `access_control` does not exist.
 *
 * Runs in separate processes: the suite's other kernels already fill most
 * of the default 128 MB memory limit, and every compiled container stays
 * loaded in the process.
 */
#[RunTestsInSeparateProcesses]
final class EntrypointFilterWithoutSecurityKernelTest extends EntrypointFilterKernelTestCase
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
    public function testKeepsLinksOfOperationsWithoutSecurity(string $format): void
    {
        $links = self::linksFor(self::clientFor(EntrypointFilterTestKernel::ENV_NO_SECURITY), $format, self::ANONYMOUS);

        // archive: JSON-LD links the unrestricted /api/archives, HAL and
        // JSON:API the operation with an expression; dossier the reverse
        $expected = 'jsonld' === $format
            ? ['archive', 'beacon', 'notice', 'vault']
            : ['beacon', 'dossier', 'notice', 'vault'];
        self::assertSame($expected, array_keys($links));
    }

    /**
     * {@see TestKernel} (no SecurityBundle, no `security` expressions):
     * the filtered entrypoint equals what API Platform's normalizer emits.
     */
    public function testTestKernelEntrypointIsUnchanged(): void
    {
        self::ensureKernelShutdown();
        $kernel = new TestKernel('test', true);
        $kernel->boot();

        try {
            $response = $kernel->handle(Request::create('/api/index.jsonld'));
            self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
            $document = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);

            $container = $kernel->getContainer()->get('test.service_container');
            $unfiltered = (new EntrypointNormalizer(
                $container->get('api_platform.metadata.resource.metadata_collection_factory'),
                $container->get('api_platform.iri_converter'),
                $container->get('api_platform.router'),
            ))->normalize(new Entrypoint($container->get('api_platform.metadata.resource.name_collection_factory')->create()));

            self::assertGreaterThan(3, \count($unfiltered));
            self::assertSame($unfiltered, $document);
        } finally {
            $kernel->shutdown();
        }
    }
}
