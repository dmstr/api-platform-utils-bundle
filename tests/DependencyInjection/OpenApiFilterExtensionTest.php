<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\DependencyInjection;

use Dmstr\ApiPlatformUtils\DependencyInjection\ApiPlatformUtilsExtension;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentFilter;
use Dmstr\ApiPlatformUtils\OpenApi\SecurityFilteredOpenApiFactory;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Reference;

final class OpenApiFilterExtensionTest extends TestCase
{
    private const array BASE = ['credential_encryption' => ['key' => 'a2V5']];

    private const array SERVICES = [
        OperationSecurityEvaluator::class,
        GrantSetResolver::class,
        OpenApiDocumentFilter::class,
        SecurityFilteredOpenApiFactory::class,
    ];

    public function testFilterIsOnByDefault(): void
    {
        $container = $this->load([self::BASE]);

        self::assertTrue($container->getParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security'));
        self::assertTrue($container->getParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations'));
        foreach (self::SERVICES as $id) {
            self::assertTrue($container->hasDefinition($id), $id);
        }
    }

    public function testFilterOffRegistersNoneOfItsServices(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['filter_operations_by_security' => false]]]);

        self::assertFalse($container->getParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security'));
        foreach (self::SERVICES as $id) {
            self::assertFalse($container->hasDefinition($id), $id);
        }
    }

    public function testShowObjectDependentOperationsSwitch(): void
    {
        $container = $this->load([self::BASE + ['openapi' => ['show_object_dependent_operations' => false]]]);

        self::assertFalse($container->getParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations'));
        self::assertSame(
            '%dmstr_api_platform_utils.openapi.show_object_dependent_operations%',
            $container->getDefinition(GrantSetResolver::class)->getArgument('$showObjectDependentOperations'),
        );
    }

    public function testFactoryDecoratesTheOpenApiFactoryOutermost(): void
    {
        $definition = $this->load([self::BASE])->getDefinition(SecurityFilteredOpenApiFactory::class);

        self::assertSame(
            ['api_platform.openapi.factory', null, SecurityFilteredOpenApiFactory::DECORATION_PRIORITY, ContainerInterface::IGNORE_ON_INVALID_REFERENCE],
            $definition->getDecoratedService(),
        );
        self::assertSame('request_stack', (string) $definition->getArgument('$requestStack'));
    }

    public function testSecurityServicesAreOptional(): void
    {
        $container = $this->load([self::BASE]);

        $this->assertOptionalReference(
            'api_platform.security.resource_access_checker',
            $container->getDefinition(OperationSecurityEvaluator::class)->getArgument('$resourceAccessChecker'),
        );

        $resolver = $container->getDefinition(GrantSetResolver::class);
        $this->assertOptionalReference('security.access_map', $resolver->getArgument('$accessMap'));
        $this->assertOptionalReference('security.access.decision_manager', $resolver->getArgument('$accessDecisionManager'));
        $this->assertOptionalReference('security.token_storage', $resolver->getArgument('$tokenStorage'));
        $this->assertOptionalReference('api_platform.router', $resolver->getArgument('$router'));
    }

    private function assertOptionalReference(string $id, mixed $argument): void
    {
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame($id, (string) $argument);
        self::assertSame(ContainerInterface::IGNORE_ON_INVALID_REFERENCE, $argument->getInvalidBehavior());
    }

    /**
     * @param list<array<string, mixed>> $configs
     */
    private function load(array $configs): ContainerBuilder
    {
        $container = new ContainerBuilder();
        (new ApiPlatformUtilsExtension())->load($configs, $container);

        return $container;
    }
}
