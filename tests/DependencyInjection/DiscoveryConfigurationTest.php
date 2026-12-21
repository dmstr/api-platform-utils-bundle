<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:20:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\DependencyInjection;

use Dmstr\ApiPlatformUtils\DependencyInjection\ApiPlatformUtilsExtension;
use Dmstr\ApiPlatformUtils\EventListener\OpenApiDocsCacheHeadersListener;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\SwaggerUiPreselectionProcessor;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\BaseNode;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\Compiler\MergeExtensionConfigurationPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

/**
 * discovery.* switches, their deprecated openapi.* aliases, the contradiction
 * check across all merged configs and the env placeholder rules.
 */
final class DiscoveryConfigurationTest extends TestCase
{
    private const string ALIAS = 'dmstr_api_platform_utils';

    private const array BASE = ['credential_encryption' => ['key' => 'a2V5']];

    private const array SERVICE_FILES = [
        'services_discovery_filter.yaml',
        'services_openapi_filter.yaml',
        'services_hydra_filter.yaml',
        'services_entrypoint_filter.yaml',
    ];

    private const array SERVICES = [
        OperationSecurityEvaluator::class,
        OperationAccessDecider::class,
        GrantSetResolver::class,
        OpenApiDocumentFilter::class,
        SecurityFilteredOpenApiFactory::class,
        OpenApiDocumentCache::POOL,
        OpenApiDocumentCache::INNER_POOL,
        OpenApiDocumentCache::class,
        SwaggerUiPreselectionProcessor::class,
        OpenApiDocsCacheHeadersListener::class,
        'dmstr_api_platform_utils.entrypoint_filter.jsonld_context',
    ];

    /** @var list<string> */
    private array $deprecations = [];

    protected function tearDown(): void
    {
        BaseNode::resetPlaceholders();
    }

    public function testDefaultsWithoutAnyKeyAndWithoutDeprecation(): void
    {
        $container = $this->load([self::BASE]);

        $this->assertEffective($container, true, true);
        self::assertSame([], $this->deprecations);
        self::assertSame(self::SERVICE_FILES, $this->loadedServiceFiles($container));
    }

    public function testNewKeysWork(): void
    {
        $container = $this->load([self::BASE + ['discovery' => ['show_object_dependent_operations' => false]]]);

        $this->assertEffective($container, true, false);
        self::assertSame([], $this->deprecations);
        self::assertSame(
            '%dmstr_api_platform_utils.discovery.show_object_dependent_operations%',
            $container->getDefinition(OperationAccessDecider::class)->getArgument('$showObjectDependentOperations'),
        );
    }

    public function testNewFilterSwitchOffRegistersNoneOfTheFourServiceFiles(): void
    {
        $container = $this->load([self::BASE + ['discovery' => ['filter_operations_by_security' => false]]]);

        $this->assertEffective($container, false, true);
        self::assertSame([], $this->loadedServiceFiles($container));
        foreach (self::SERVICES as $id) {
            self::assertFalse($container->hasDefinition($id), $id);
        }
    }

    public function testFilterSwitchOnLoadsAllFourServiceFiles(): void
    {
        $container = $this->load([self::BASE + ['discovery' => ['filter_operations_by_security' => true]]]);

        self::assertSame(self::SERVICE_FILES, $this->loadedServiceFiles($container));
        foreach (self::SERVICES as $id) {
            self::assertTrue($container->hasDefinition($id), $id);
        }
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function oldKeys(): iterable
    {
        yield 'filter' => ['filter_operations_by_security', false];
        yield 'show object' => ['show_object_dependent_operations', false];
    }

    #[DataProvider('oldKeys')]
    public function testOldKeyAloneWorksAndIsDeprecated(string $key, bool $value): void
    {
        $container = $this->load([self::BASE + ['openapi' => [$key => $value]]]);

        $this->assertEffective(
            $container,
            'filter_operations_by_security' === $key ? $value : true,
            'show_object_dependent_operations' === $key ? $value : true,
        );
        self::assertSame(
            [\sprintf('Since dmstr/api-platform-utils-bundle 0.10.0: The "%1$s" option under "dmstr_api_platform_utils.openapi" is deprecated, use "dmstr_api_platform_utils.discovery.%1$s" instead; it will be removed in 0.12.0.', $key)],
            $this->deprecations,
        );
    }

    public function testCacheLifetimeAloneTriggersNoDeprecation(): void
    {
        $this->load([self::BASE + ['openapi' => ['cache_lifetime' => 60]]]);

        self::assertSame([], $this->deprecations);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function switchKeys(): iterable
    {
        yield 'filter' => ['filter_operations_by_security'];
        yield 'show object' => ['show_object_dependent_operations'];
    }

    #[DataProvider('switchKeys')]
    public function testContradictionFailsAndNamesBothKeys(string $key): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('"dmstr_api_platform_utils.openapi.%1$s" (deprecated) is false, but "dmstr_api_platform_utils.discovery.%1$s" is true', $key));

        $this->load([self::BASE + ['openapi' => [$key => false], 'discovery' => [$key => true]]]);
    }

    public function testContradictionAcrossConfigFilesFails(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"dmstr_api_platform_utils.openapi.filter_operations_by_security" (deprecated) is true, but "dmstr_api_platform_utils.discovery.filter_operations_by_security" is false');

        $this->load([
            self::BASE + ['openapi' => ['filter_operations_by_security' => true]],
            ['discovery' => ['filter_operations_by_security' => false]],
        ]);
    }

    #[DataProvider('oldKeys')]
    public function testSameValueInBothKeysIsFine(string $key, bool $value): void
    {
        $container = $this->load([self::BASE + ['openapi' => [$key => $value], 'discovery' => [$key => $value]]]);

        self::assertSame($value, $container->getParameter('dmstr_api_platform_utils.discovery.' . $key));
        self::assertSame($value, $container->getParameter('dmstr_api_platform_utils.openapi.' . $key));
    }

    public function testPrependedOldKeyAgainstDifferingNewKeyFails(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new ApiPlatformUtilsExtension());
        $container->registerExtension(self::prependingExtension(['openapi' => ['filter_operations_by_security' => false]]));
        $container->loadFromExtension('prepending_test', []);
        $container->loadFromExtension(self::ALIAS, self::BASE + ['discovery' => ['filter_operations_by_security' => true]]);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"dmstr_api_platform_utils.openapi.filter_operations_by_security" (deprecated) is false, but "dmstr_api_platform_utils.discovery.filter_operations_by_security" is true');

        (new MergeExtensionConfigurationPass())->process($container);
    }

    public function testPrependedOldKeyAloneIsDeprecatedAndApplies(): void
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new ApiPlatformUtilsExtension());
        $container->registerExtension(self::prependingExtension(['openapi' => ['filter_operations_by_security' => false]]));
        $container->loadFromExtension('prepending_test', []);
        $container->loadFromExtension(self::ALIAS, self::BASE);

        $this->captureDeprecations(static fn () => (new MergeExtensionConfigurationPass())->process($container));

        self::assertFalse($container->getParameter('dmstr_api_platform_utils.discovery.filter_operations_by_security'));
        self::assertFalse($container->hasDefinition(OperationAccessDecider::class));
        self::assertCount(1, $this->deprecations);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function filterSections(): iterable
    {
        yield 'new key' => ['discovery'];
        yield 'old key' => ['openapi'];
    }

    #[DataProvider('filterSections')]
    public function testEnvPlaceholderInFilterSwitchFails(string $section): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(\sprintf('"dmstr_api_platform_utils.%s.filter_operations_by_security" cannot be set from an environment variable', $section));

        $this->compile([self::BASE + [$section => ['filter_operations_by_security' => '%env(bool:DISCOVERY_FILTER)%']]]);
    }

    public function testEnvPlaceholderInShowObjectSwitchIsAllowed(): void
    {
        $container = $this->compile([self::BASE + ['discovery' => ['show_object_dependent_operations' => '%env(bool:SHOW_OBJECT)%']]]);

        $value = $container->getParameter('dmstr_api_platform_utils.discovery.show_object_dependent_operations');
        self::assertIsString($value);
        self::assertSame('%env(bool:SHOW_OBJECT)%', $container->resolveEnvPlaceholders($value, '%%env(%s)%%'));
        self::assertSame($value, $container->getParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations'));
    }

    public function testIdenticalEnvPlaceholdersInOldAndNewShowObjectKeyPass(): void
    {
        $container = $this->compile([self::BASE + [
            'openapi' => ['show_object_dependent_operations' => '%env(bool:SHOW_OBJECT)%'],
            'discovery' => ['show_object_dependent_operations' => '%env(bool:SHOW_OBJECT)%'],
        ]]);

        $value = $container->getParameter('dmstr_api_platform_utils.discovery.show_object_dependent_operations');
        self::assertSame('%env(bool:SHOW_OBJECT)%', $container->resolveEnvPlaceholders($value, '%%env(%s)%%'));
    }

    /**
     * @return iterable<string, array{mixed, mixed, string}>
     */
    public static function unprovableShowObjectPairs(): iterable
    {
        yield 'env vs literal' => ['%env(bool:SHOW_OBJECT)%', true, '"dmstr_api_platform_utils.openapi.show_object_dependent_operations" (deprecated) is "%env(bool:SHOW_OBJECT)%" and "dmstr_api_platform_utils.discovery.show_object_dependent_operations" is true'];
        yield 'literal vs env' => [false, '%env(bool:SHOW_OBJECT)%', '"dmstr_api_platform_utils.openapi.show_object_dependent_operations" (deprecated) is false and "dmstr_api_platform_utils.discovery.show_object_dependent_operations" is "%env(bool:SHOW_OBJECT)%"'];
        yield 'two env expressions' => ['%env(bool:SHOW_OBJECT)%', '%env(bool:OTHER)%', '"dmstr_api_platform_utils.openapi.show_object_dependent_operations" (deprecated) is "%env(bool:SHOW_OBJECT)%" and "dmstr_api_platform_utils.discovery.show_object_dependent_operations" is "%env(bool:OTHER)%"'];
    }

    #[DataProvider('unprovableShowObjectPairs')]
    public function testUnprovableShowObjectPairFails(mixed $old, mixed $new, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);
        $this->expectExceptionMessage('Set only "dmstr_api_platform_utils.discovery.show_object_dependent_operations"');

        $this->compile([self::BASE + [
            'openapi' => ['show_object_dependent_operations' => $old],
            'discovery' => ['show_object_dependent_operations' => $new],
        ]]);
    }

    private function assertEffective(ContainerBuilder $container, bool $filter, bool $showObject): void
    {
        foreach (['discovery', 'openapi'] as $section) {
            self::assertSame($filter, $container->getParameter(\sprintf('dmstr_api_platform_utils.%s.filter_operations_by_security', $section)), $section);
            self::assertSame($showObject, $container->getParameter(\sprintf('dmstr_api_platform_utils.%s.show_object_dependent_operations', $section)), $section);
        }
    }

    /**
     * @return list<string> basenames of the loaded discovery service files, in load order
     */
    private function loadedServiceFiles(ContainerBuilder $container): array
    {
        $files = [];
        foreach ($container->getResources() as $resource) {
            if ($resource instanceof FileResource && \in_array(basename((string) $resource), self::SERVICE_FILES, true)) {
                $files[] = basename((string) $resource);
            }
        }

        return $files;
    }

    /**
     * Plain Extension::load(), deprecations captured.
     *
     * @param list<array<string, mixed>> $configs
     */
    private function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $this->captureDeprecations(static fn () => (new ApiPlatformUtilsExtension())->load($configs, $container));

        return $container;
    }

    /**
     * The way the kernel loads extension configs: %env()% resolved to
     * placeholders by MergeExtensionConfigurationPass before load().
     *
     * @param list<array<string, mixed>> $configs
     */
    private function compile(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->registerExtension(new ApiPlatformUtilsExtension());
        foreach ($configs as $config) {
            $container->loadFromExtension(self::ALIAS, $config);
        }

        $this->captureDeprecations(static fn () => (new MergeExtensionConfigurationPass())->process($container));

        return $container;
    }

    /**
     * Stands for another bundle that prepends dmstr_api_platform_utils config.
     *
     * @param array<string, mixed> $config
     */
    private static function prependingExtension(array $config): Extension
    {
        return new class($config) extends Extension implements PrependExtensionInterface {
            /**
             * @param array<string, mixed> $config
             */
            public function __construct(private readonly array $config)
            {
            }

            public function prepend(ContainerBuilder $container): void
            {
                $container->prependExtensionConfig('dmstr_api_platform_utils', $this->config);
            }

            public function load(array $configs, ContainerBuilder $container): void
            {
            }

            public function getAlias(): string
            {
                return 'prepending_test';
            }
        };
    }

    private function captureDeprecations(\Closure $callback): void
    {
        set_error_handler(function (int $type, string $message): bool {
            if (\E_USER_DEPRECATED !== $type) {
                return false;
            }
            $this->deprecations[] = $message;

            return true;
        });

        try {
            $callback();
        } finally {
            restore_error_handler();
        }
    }
}

// - revised 2026-12-02 (entrypoint context filter decorator in the service list)
