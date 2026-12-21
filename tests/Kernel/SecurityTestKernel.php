<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\CountingDocumentFilter;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\ForeignPathDecorator;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\InvalidatorConsumer;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\OpenApi\StateDescriptionDecorator;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProcessor;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Adapter\TagAwareAdapter;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Kernel for the end-to-end tests of the OpenAPI filter: FrameworkBundle,
 * SecurityBundle, API Platform (Swagger UI on) and this bundle, with a
 * stateless `^/api` firewall (HTTP basic, in-memory users, password equals
 * the user name):
 *
 * - `member`, `member2`: authenticated, no role;
 * - `admin`: `ROLE_ADMIN`.
 *
 * Resources come from `tests/Fixtures/OpenApiFilter/Resource`.
 * {@see ForeignPathDecorator} decorates the OpenAPI factory at -10 and adds
 * a security scheme, a global `security` and two paths without operation.
 * The bundle's document filter is replaced by {@see CountingDocumentFilter}.
 * API Platform marks every response `public` with `s-maxage`.
 *
 * The environment selects the variant; each has its own cache directory:
 *
 * - {@see self::ENV_FILTER}: defaults (filter on, object-dependent
 *   operations listed, cache on) and {@see self::ACCESS_CONTROL};
 * - {@see self::ENV_HIDE_OBJECT}: `show_object_dependent_operations: false`;
 * - {@see self::ENV_FILTER_OFF}: `filter_operations_by_security: false`;
 * - {@see self::ENV_LOCKED}: `api_platform.defaults.security` requires
 *   `ROLE_ADMIN` for every operation without an own expression, and
 *   `access_control` requires authentication for everything under `/api`
 *   except the docs;
 * - {@see self::ENV_SHARED_A}, {@see self::ENV_SHARED_B}: like ENV_FILTER,
 *   but the bundle's cache pool lives in one directory and namespace shared
 *   by both. B differs from A in the API title and in one
 *   `access_control` rule that no anonymous decision depends on. The
 *   pool replaces the service and is not tag-aware;
 * - {@see self::ENV_NO_CACHE}: `openapi.cache_lifetime: 0`;
 * - {@see self::ENV_TAGGED_A}, {@see self::ENV_TAGGED_B}: like ENV_FILTER,
 *   with `openapi.cache_pool` set to {@see self::TAGGED_POOL}, a tag-aware
 *   pool in one directory and namespace shared by both (a storage shared by
 *   web and worker processes). B differs from A in the API title only;
 * - {@see self::ENV_FRAMEWORK_POOL}: `openapi.cache_pool` set to
 *   {@see self::FRAMEWORK_POOL}, a FrameworkBundle pool with `tags: true`;
 * - {@see self::ENV_UNTAGGED_POOL}: `openapi.cache_pool` set to
 *   {@see self::UNTAGGED_POOL}, which is not tag-aware: the build fails.
 *
 * {@see StateDescriptionDecorator} (inside ForeignPathDecorator) writes
 * application state into the document, and {@see InvalidatorConsumer} is
 * autowired in every variant.
 */
final class SecurityTestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string FIXTURES_DIR = __DIR__ . '/../Fixtures/OpenApiFilter';

    public const string ENV_FILTER = 'openapi_filter';
    public const string ENV_HIDE_OBJECT = 'openapi_filter_hide_object';
    public const string ENV_FILTER_OFF = 'openapi_filter_off';
    public const string ENV_LOCKED = 'openapi_filter_locked';
    public const string ENV_SHARED_A = 'openapi_filter_shared_a';
    public const string ENV_SHARED_B = 'openapi_filter_shared_b';
    public const string ENV_NO_CACHE = 'openapi_filter_no_cache';
    public const string ENV_TAGGED_A = 'openapi_filter_tagged_a';
    public const string ENV_TAGGED_B = 'openapi_filter_tagged_b';
    public const string ENV_FRAMEWORK_POOL = 'openapi_filter_framework_pool';
    public const string ENV_UNTAGGED_POOL = 'openapi_filter_untagged_pool';

    public const string TAGGED_POOL = 'test.openapi_tagged_pool';
    public const string FRAMEWORK_POOL = 'test.openapi_framework_pool';
    public const string UNTAGGED_POOL = 'test.openapi_untagged_pool';

    public const string TITLE = 'Filter Test API';
    public const string TITLE_B = 'Filter Test API B';

    /** @var list<string> */
    public const array USERS = ['member', 'member2', 'admin'];

    public const array ACCESS_CONTROL = [
        ['path' => '^/api/docs', 'roles' => 'PUBLIC_ACCESS'],
        ['path' => '^/api/pamphlets$', 'methods' => ['POST'], 'roles' => 'ROLE_ADMIN'],
        ['path' => '^/api/admin', 'roles' => 'ROLE_ADMIN'],
        ['path' => '^/api/foreign/private', 'roles' => 'IS_AUTHENTICATED_FULLY'],
        ['path' => '^/api', 'roles' => 'PUBLIC_ACCESS'],
    ];

    public const array ACCESS_CONTROL_LOCKED = [
        ['path' => '^/api/docs', 'roles' => 'PUBLIC_ACCESS'],
        ['path' => '^/api', 'roles' => 'IS_AUTHENTICATED_FULLY'],
    ];

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new ApiPlatformBundle();
        yield new ApiPlatformUtilsBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 2);
    }

    public function getCacheDir(): string
    {
        return self::tempDir() . '/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return self::tempDir() . '/log';
    }

    /**
     * Directory of the cache pool shared by ENV_SHARED_A and ENV_SHARED_B.
     */
    public static function sharedPoolDir(): string
    {
        return self::tempDir() . '/shared-pool';
    }

    /**
     * Factory for `doctrine.orm.entity_manager`, which some bundle services
     * need; the in-memory connection is never opened.
     */
    public static function createEntityManager(string $cacheDir): EntityManagerInterface
    {
        $paths = [self::FIXTURES_DIR . '/Resource'];
        $config = method_exists(ORMSetup::class, 'createAttributeMetadataConfig')
            ? ORMSetup::createAttributeMetadataConfig($paths, true)
            : ORMSetup::createAttributeMetadataConfiguration($paths, true, $cacheDir . '/doctrine/proxies');
        if (method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);

        return new EntityManager($connection, $config);
    }

    /**
     * Factory for the `twig` service that API Platform's SwaggerUiProcessor
     * needs. twig/twig is no dependency of this bundle; without it a
     * stand-in is loaded (see SwaggerUi/twig-environment-stub.php) at the
     * moment Swagger UI is rendered, never while the container compiles.
     */
    public static function createTwig(): object
    {
        if (!class_exists(\Twig\Environment::class)) {
            require_once self::FIXTURES_DIR . '/SwaggerUi/twig-environment-stub.php';
        }

        return new \Twig\Environment(...(class_exists(\Twig\Loader\ArrayLoader::class) ? [new \Twig\Loader\ArrayLoader()] : []));
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $framework = [
            'secret' => 'openapi-filter-test-secret',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
            'serializer' => ['enabled' => true],
            'property_info' => ['enabled' => true],
            'validation' => ['enabled' => true],
        ];
        if (self::ENV_FRAMEWORK_POOL === $this->environment) {
            $framework['cache'] = ['pools' => [self::FRAMEWORK_POOL => ['adapter' => 'cache.adapter.filesystem', 'tags' => true, 'public' => true]]];
        }
        $container->extension('framework', $framework);

        $users = [];
        foreach (self::USERS as $name) {
            $users[$name] = ['password' => $name, 'roles' => 'admin' === $name ? ['ROLE_ADMIN'] : []];
        }
        $accessControl = self::ENV_LOCKED === $this->environment ? self::ACCESS_CONTROL_LOCKED : self::ACCESS_CONTROL;
        if (self::ENV_SHARED_B === $this->environment) {
            $accessControl[2]['roles'] = 'ROLE_SUPER_ADMIN';
        }
        $container->extension('security', [
            'password_hashers' => [InMemoryUser::class => 'plaintext'],
            'providers' => ['memory' => ['memory' => ['users' => $users]]],
            'firewalls' => [
                'api' => [
                    'pattern' => '^/api',
                    'stateless' => true,
                    'provider' => 'memory',
                    'http_basic' => null,
                ],
            ],
            'access_control' => $accessControl,
        ]);

        $defaults = [
            'cache_headers' => ['max_age' => 60, 'shared_max_age' => 120],
        ];
        if (self::ENV_LOCKED === $this->environment) {
            $defaults['security'] = "is_granted('ROLE_ADMIN')";
        }
        $container->extension('api_platform', [
            'title' => \in_array($this->environment, [self::ENV_SHARED_B, self::ENV_TAGGED_B], true) ? self::TITLE_B : self::TITLE,
            'version' => '1.0.0',
            'enable_swagger_ui' => true,
            'enable_re_doc' => false,
            'enable_docs' => true,
            // html: Swagger UI also answers a text/html request on a resource URL
            'formats' => ['jsonld' => ['application/ld+json'], 'html' => ['text/html']],
            'mapping' => ['paths' => [self::FIXTURES_DIR . '/Resource']],
            'http_cache' => ['public' => true],
            'defaults' => $defaults,
        ]);

        $openapi = [];
        if (self::ENV_HIDE_OBJECT === $this->environment) {
            $openapi['show_object_dependent_operations'] = false;
        }
        if (self::ENV_FILTER_OFF === $this->environment) {
            $openapi['filter_operations_by_security'] = false;
        }
        if (self::ENV_NO_CACHE === $this->environment) {
            $openapi['cache_lifetime'] = 0;
        }
        $openapi['cache_pool'] = match ($this->environment) {
            self::ENV_TAGGED_A, self::ENV_TAGGED_B => self::TAGGED_POOL,
            self::ENV_FRAMEWORK_POOL => self::FRAMEWORK_POOL,
            self::ENV_UNTAGGED_POOL => self::UNTAGGED_POOL,
            default => null,
        };
        $container->extension('dmstr_api_platform_utils', [
            'credential_encryption' => ['key' => str_repeat('k', 32)],
            'openapi' => $openapi,
        ]);

        $services = $container->services();
        // the tests provoke 401/403 on purpose; keep their logs off stderr
        $services->set('logger', NullLogger::class);
        $services->set('doctrine.orm.entity_manager', EntityManagerInterface::class)
            ->factory([self::class, 'createEntityManager'])
            ->args([param('kernel.cache_dir')]);
        $services->set('twig', \Twig\Environment::class)
            ->factory([self::class, 'createTwig']);
        $services->set(FixtureProvider::class)->tag('api_platform.state_provider');
        $services->set(FixtureProcessor::class)->tag('api_platform.state_processor');
        $services->set(ForeignPathDecorator::class)
            ->decorate('api_platform.openapi.factory', null, ForeignPathDecorator::DECORATION_PRIORITY)
            ->args([service('.inner')]);
        $services->set(StateDescriptionDecorator::class)
            ->decorate('api_platform.openapi.factory', null, StateDescriptionDecorator::DECORATION_PRIORITY)
            ->args([service('.inner')]);
        $services->set(InvalidatorConsumer::class)->autowire()->public();

        if (self::ENV_FILTER_OFF !== $this->environment) {
            $services->set(OpenApiDocumentFilter::class, CountingDocumentFilter::class);
        }
        if (\in_array($this->environment, [self::ENV_SHARED_A, self::ENV_SHARED_B], true)) {
            // one storage for both variants: only the keys keep them apart
            $services->set(OpenApiDocumentCache::POOL, FilesystemAdapter::class)
                ->args(['openapi-filter-shared', 0, self::sharedPoolDir()]);
        }
        if (\in_array($this->environment, [self::ENV_TAGGED_A, self::ENV_TAGGED_B], true)) {
            // tag-aware, one storage for both variants (also for the tag versions)
            $services->set(self::TAGGED_POOL, TagAwareAdapter::class)
                ->args([inline_service(FilesystemAdapter::class)->args(['openapi-filter-tagged', 0, self::sharedPoolDir()])])
                ->public();
        }
        if (self::ENV_UNTAGGED_POOL === $this->environment) {
            $services->set(self::UNTAGGED_POOL, FilesystemAdapter::class)
                ->args(['openapi-filter-untagged', 0, self::sharedPoolDir()]);
        }
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('.', 'api_platform')->prefix('/api');
    }

    /**
     * Overrides MicroKernelTrait::getConfigDir(), see TestKernel.
     */
    private function getConfigDir(): string
    {
        return self::tempDir() . '/config';
    }

    /**
     * One directory per checkout and kernel class.
     */
    private static function tempDir(): string
    {
        return sys_get_temp_dir() . '/dmstr-api-platform-utils-bundle-' . md5(\dirname(__DIR__, 2)) . '-openapi-filter';
    }
}
