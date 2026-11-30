<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard;

use ApiPlatform\Symfony\Bundle\ApiPlatformBundle;
use Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\BrokenProvider;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\EmptyCollectionProvider;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\NoteProcessor;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\NoteProvider;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\VaultProvider;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Security\Core\User\InMemoryUser;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

/**
 * Kernel for the OpenAPI guard tests: API Platform, this bundle (with its
 * OpenAPI filter on) and a stateless `^/api` firewall with HTTP basic and
 * in-memory users `user` (ROLE_USER) and `admin` (ROLE_ADMIN, inherits
 * ROLE_USER); the password equals the user name. `access_control` lets
 * everyone through, so operation `security` expressions decide.
 *
 * The environment selects the resources:
 * - {@see self::ENV_CONSISTENT}: `Resource/` only, where documentation and
 *   access agree;
 * - {@see self::ENV_INCONSISTENT}: plus `Inconsistent/`, an operation that
 *   is documented for ROLE_USER but answers 403;
 * - {@see self::ENV_BROKEN}: plus `Broken/`, an operation that answers 500.
 *
 * Cache and logs live under sys_get_temp_dir(), one directory per checkout
 * and kernel class.
 */
final class GuardTestKernel extends Kernel
{
    use MicroKernelTrait;

    /** Same as APP_ENV in phpunit.dist.xml, so a client created without options gets it */
    public const string ENV_CONSISTENT = 'test';
    public const string ENV_INCONSISTENT = 'guard_inconsistent';
    public const string ENV_BROKEN = 'guard_broken';

    /** @var array<string, string> caller name => user name; anonymous has none */
    public const array USERS = ['user' => 'user', 'admin' => 'admin'];

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SecurityBundle();
        yield new ApiPlatformBundle();
        yield new ApiPlatformUtilsBundle();
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__, 3);
    }

    public function getCacheDir(): string
    {
        return $this->getTempDir() . '/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return $this->getTempDir() . '/log';
    }

    /**
     * Factory for `doctrine.orm.entity_manager`, which some bundle services
     * need; the in-memory connection is never opened.
     */
    public static function createEntityManager(string $cacheDir): EntityManagerInterface
    {
        $paths = [__DIR__ . '/Resource'];
        $config = method_exists(ORMSetup::class, 'createAttributeMetadataConfig')
            ? ORMSetup::createAttributeMetadataConfig($paths, true)
            : ORMSetup::createAttributeMetadataConfiguration($paths, true, $cacheDir . '/doctrine/proxies');
        if (method_exists($config, 'enableNativeLazyObjects')) {
            $config->enableNativeLazyObjects(true);
        }

        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);

        return new EntityManager($connection, $config);
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        $container->extension('framework', [
            'secret' => 'guard-test-secret',
            'test' => true,
            'http_method_override' => false,
            'handle_all_throwables' => true,
            'php_errors' => ['log' => true],
            'router' => ['utf8' => true],
            'serializer' => ['enabled' => true],
            'property_info' => ['enabled' => true],
            'validation' => ['enabled' => true],
        ]);

        $users = [];
        foreach (self::USERS as $name) {
            $users[$name] = ['password' => $name, 'roles' => ['ROLE_' . strtoupper($name)]];
        }
        $container->extension('security', [
            'password_hashers' => [InMemoryUser::class => 'plaintext'],
            'role_hierarchy' => ['ROLE_ADMIN' => ['ROLE_USER']],
            'providers' => ['memory' => ['memory' => ['users' => $users]]],
            'firewalls' => [
                'api' => [
                    'pattern' => '^/api',
                    'stateless' => true,
                    'provider' => 'memory',
                    'http_basic' => null,
                ],
            ],
            'access_control' => [
                ['path' => '^/api', 'roles' => 'PUBLIC_ACCESS'],
            ],
        ]);

        $paths = [__DIR__ . '/Resource'];
        if (self::ENV_INCONSISTENT === $this->environment) {
            $paths[] = __DIR__ . '/Inconsistent';
        }
        if (self::ENV_BROKEN === $this->environment) {
            $paths[] = __DIR__ . '/Broken';
        }
        $container->extension('api_platform', [
            'title' => 'Guard Test API',
            'version' => '1.0.0',
            'enable_swagger_ui' => false,
            'enable_re_doc' => false,
            'enable_docs' => true,
            'mapping' => ['paths' => $paths],
        ]);

        $container->extension('dmstr_api_platform_utils', [
            'credential_encryption' => ['key' => str_repeat('k', 32)],
        ]);

        $services = $container->services();
        // the fixtures provoke 403/404/500 on purpose; keep their logs off stderr
        $services->set('logger', NullLogger::class);
        $services->set('doctrine.orm.entity_manager', EntityManagerInterface::class)
            ->factory([self::class, 'createEntityManager'])
            ->args([param('kernel.cache_dir')]);
        foreach ([NoteProvider::class, EmptyCollectionProvider::class, BrokenProvider::class] as $provider) {
            $services->set($provider)->tag('api_platform.state_provider');
        }
        $services->set(VaultProvider::class)
            ->args([service('security.authorization_checker')])
            ->tag('api_platform.state_provider');
        $services->set(NoteProcessor::class)->tag('api_platform.state_processor');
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
        return $this->getTempDir() . '/config';
    }

    private function getTempDir(): string
    {
        return sys_get_temp_dir() . '/dmstr-api-platform-utils-bundle-' . md5($this->getProjectDir()) . '-guard';
    }
}
