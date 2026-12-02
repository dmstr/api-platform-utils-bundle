<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\TamperingDocumentationListener;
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
 * Kernel for the end-to-end tests of the Hydra documentation filter:
 * FrameworkBundle, SecurityBundle, API Platform (`hydra_prefix: true`,
 * JSON-LD only, no Swagger UI) and this bundle, with the same stateless
 * `^/api` firewall and users as {@see SecurityTestKernel} (HTTP basic,
 * password equals the user name; `member` without role, `admin` with
 * `ROLE_ADMIN`). Resources come from `tests/Fixtures/HydraFilter/Resource`.
 *
 * The environment selects the variant; each has its own cache directory:
 *
 * - {@see self::ENV_FILTER}: defaults and {@see self::ACCESS_CONTROL};
 * - {@see self::ENV_HIDE_OBJECT}: `show_object_dependent_operations: false`;
 * - {@see self::ENV_FILTER_OFF}: `filter_operations_by_security: false`;
 * - {@see self::ENV_LOCKED}: `access_control` requires authentication for
 *   everything under `/api` except the docs;
 * - {@see self::ENV_NO_ENTRYPOINT}: `enable_entrypoint: false`;
 * - {@see self::ENV_UNPREFIXED}: `hydra_prefix: false` (API Platform's default);
 * - {@see self::ENV_TAMPER}: {@see TamperingDocumentationListener} changes
 *   the document before the filter;
 * - {@see self::ENV_NO_SECURITY}: without SecurityBundle;
 * - {@see self::ENV_REFERENCES}: as {@see self::ENV_FILTER}, but every
 *   user also has {@see self::ROLE_REFERENCE}, which the reference
 *   fixtures (`Gadget`, `Gizmo`, `Widget`) require; in every other
 *   environment they are removed for every caller;
 * - {@see self::ENV_NO_ETAG}: as {@see self::ENV_FILTER}, but
 *   `defaults.cache_headers.etag: false`.
 */
final class HydraFilterTestKernel extends Kernel
{
    use MicroKernelTrait;

    public const string FIXTURES_DIR = __DIR__ . '/../Fixtures/HydraFilter';

    public const string ENV_FILTER = 'hydra_filter';
    public const string ENV_HIDE_OBJECT = 'hydra_filter_hide_object';
    public const string ENV_FILTER_OFF = 'hydra_filter_off';
    public const string ENV_LOCKED = 'hydra_filter_locked';
    public const string ENV_NO_ENTRYPOINT = 'hydra_filter_no_entrypoint';
    public const string ENV_UNPREFIXED = 'hydra_filter_unprefixed';
    public const string ENV_TAMPER = 'hydra_filter_tamper';
    public const string ENV_NO_SECURITY = 'hydra_filter_no_security';
    public const string ENV_REFERENCES = 'hydra_filter_references';
    public const string ENV_NO_ETAG = 'hydra_filter_no_etag';

    public const string ROLE_REFERENCE = 'ROLE_REFERENCE';

    public const string TRUSTED_HOST = 'trusted.example';

    public const array ACCESS_CONTROL = [
        ['path' => '^/api/docs', 'roles' => 'PUBLIC_ACCESS'],
        ['path' => '^/api/admin', 'roles' => 'ROLE_ADMIN'],
        ['path' => '^/api/gauges', 'allow_if' => "request.getHost() == '" . self::TRUSTED_HOST . "' or is_granted('ROLE_ADMIN')"],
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
            'secret' => 'hydra-filter-test-secret',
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
            $users = [];
            foreach (SecurityTestKernel::USERS as $name) {
                $roles = 'admin' === $name ? ['ROLE_ADMIN'] : [];
                if (self::ENV_REFERENCES === $this->environment) {
                    $roles[] = self::ROLE_REFERENCE;
                }
                $users[$name] = ['password' => $name, 'roles' => $roles];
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
                'access_control' => self::ENV_LOCKED === $this->environment
                    ? SecurityTestKernel::ACCESS_CONTROL_LOCKED
                    : self::ACCESS_CONTROL,
            ]);
        }

        $container->extension('api_platform', [
            'title' => 'Hydra Filter Test API',
            'version' => '1.0.0',
            'enable_swagger_ui' => false,
            'enable_re_doc' => false,
            'enable_docs' => true,
            'enable_entrypoint' => self::ENV_NO_ENTRYPOINT !== $this->environment,
            'formats' => ['jsonld' => ['application/ld+json']],
            'serializer' => ['hydra_prefix' => self::ENV_UNPREFIXED !== $this->environment],
            'mapping' => ['paths' => [self::FIXTURES_DIR . '/Resource']],
        ] + (self::ENV_NO_ETAG === $this->environment ? ['defaults' => ['cache_headers' => ['etag' => false]]] : []));

        $discovery = [];
        if (self::ENV_HIDE_OBJECT === $this->environment) {
            $discovery['show_object_dependent_operations'] = false;
        }
        if (self::ENV_FILTER_OFF === $this->environment) {
            $discovery['filter_operations_by_security'] = false;
        }
        $container->extension('dmstr_api_platform_utils', [
            'credential_encryption' => ['key' => str_repeat('k', 32)],
            'discovery' => $discovery,
        ]);

        $services = $container->services();
        $services->set('logger', NullLogger::class);
        // never opened: the in-memory connection of the OpenAPI filter kernel
        $services->set('doctrine.orm.entity_manager', EntityManagerInterface::class)
            ->factory([SecurityTestKernel::class, 'createEntityManager'])
            ->args([param('kernel.cache_dir')]);

        if (self::ENV_TAMPER === $this->environment) {
            $services->set(TamperingDocumentationListener::class)->tag('kernel.event_subscriber');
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
        return sys_get_temp_dir() . '/dmstr-api-platform-utils-bundle-' . md5(\dirname(__DIR__, 2)) . '-hydra-filter';
    }
}
// - revised 2026-12-01 (environment for references to removed classes)
// - revised 2026-12-02 (environment without ETag)
