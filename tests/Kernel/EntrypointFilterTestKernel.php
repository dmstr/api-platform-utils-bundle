<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiFilter\State\FixtureProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;

/**
 * Kernel for the end-to-end tests of the entrypoint link filter: like
 * {@see SecurityTestKernel} (same users, stateless HTTP basic firewall on
 * `^/api`, its entity manager factory and fixture provider), but with the
 * formats JSON-LD, HAL and JSON:API, without Swagger UI, and with the
 * resources of `tests/Fixtures/EntrypointFilter/Resource`.
 *
 * - {@see self::ENV_FILTER}: defaults (filter on) and {@see self::ACCESS_CONTROL};
 * - {@see self::ENV_FILTER_OFF}: `discovery.filter_operations_by_security: false`;
 * - {@see self::ENV_NO_SECURITY}: filter on, but without the SecurityBundle
 *   (no firewall, no `access_control`, no expression evaluation);
 * - {@see self::ENV_PUBLIC_CACHE}: like ENV_FILTER, plus a public HTTP cache
 *   configuration (`http_cache.public: true`, `defaults.cache_headers` with
 *   `max_age` 60 and `shared_max_age` 120).
 */
final class EntrypointFilterTestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string FIXTURES_DIR = __DIR__ . '/../Fixtures/EntrypointFilter';

    public const string ENV_FILTER = 'entrypoint_filter';
    public const string ENV_FILTER_OFF = 'entrypoint_filter_off';
    public const string ENV_NO_SECURITY = 'entrypoint_filter_no_security';
    public const string ENV_PUBLIC_CACHE = 'entrypoint_filter_public_cache';

    /** Host for which the `allow_if` rule grants `/api/beacons`. */
    public const string BEACON_HOST = 'beacon.example';

    public const array ACCESS_CONTROL = [
        ['path' => '^/api/docs', 'roles' => 'PUBLIC_ACCESS'],
        ['path' => '^/api/vaults', 'roles' => 'ROLE_ADMIN'],
        ['path' => '^/api/beacons', 'allow_if' => "request.getHost() == '" . self::BEACON_HOST . "'"],
        ['path' => '^/api', 'roles' => 'PUBLIC_ACCESS'],
    ];

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        if (self::ENV_NO_SECURITY !== $this->environment) {
            yield new SecurityBundle();
        }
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

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'entrypoint-filter-test-secret',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
            'serializer' => ['enabled' => true],
            'property_info' => ['enabled' => true],
            'validation' => ['enabled' => true],
        ]);

        if (self::ENV_NO_SECURITY !== $this->environment) {
            $this->configureSecurity($container);
        }

        $formats = [
            'jsonld' => ['application/ld+json'],
            'jsonhal' => ['application/hal+json'],
            'jsonapi' => ['application/vnd.api+json'],
        ];
        $apiPlatform = [
            'title' => 'Entrypoint Filter Test API',
            'version' => '1.0.0',
            'enable_swagger_ui' => false,
            'enable_re_doc' => false,
            'enable_docs' => true,
            'formats' => $formats,
            // the entrypoint formats are the docs formats it has a normalizer for
            'docs_formats' => $formats + ['jsonopenapi' => ['application/vnd.openapi+json']],
            'mapping' => ['paths' => [self::FIXTURES_DIR . '/Resource']],
        ];
        if (self::ENV_PUBLIC_CACHE === $this->environment) {
            $apiPlatform['http_cache'] = ['public' => true];
            $apiPlatform['defaults'] = ['cache_headers' => ['max_age' => 60, 'shared_max_age' => 120]];
        }
        $container->extension('api_platform', $apiPlatform);

        $discovery = [];
        if (self::ENV_FILTER_OFF === $this->environment) {
            $discovery['filter_operations_by_security'] = false;
        }
        $container->extension('dmstr_api_platform_utils', [
            'credential_encryption' => ['key' => str_repeat('k', 32)],
            'discovery' => $discovery,
        ]);

        $services = $container->services();
        $services->set('logger', NullLogger::class);
        $services->set('doctrine.orm.entity_manager', EntityManagerInterface::class)
            ->factory([SecurityTestKernel::class, 'createEntityManager'])
            ->args([param('kernel.cache_dir')]);
        $services->set(FixtureProvider::class)->tag('api_platform.state_provider');
    }

    /**
     * Users, firewall and `access_control` as in {@see SecurityTestKernel}.
     */
    private function configureSecurity(ContainerConfigurator $container): void
    {
        $users = [];
        foreach (SecurityTestKernel::USERS as $name) {
            $users[$name] = ['password' => $name, 'roles' => 'admin' === $name ? ['ROLE_ADMIN'] : []];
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
            'access_control' => self::ACCESS_CONTROL,
        ]);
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
        return sys_get_temp_dir() . '/dmstr-api-platform-utils-bundle-' . md5(\dirname(__DIR__, 2)) . '-entrypoint-filter';
    }
}

// - revised 2026-11-30 (environment with a public HTTP cache configuration)
