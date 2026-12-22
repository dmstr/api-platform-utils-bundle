<?php
// file generated with AI assistance: Claude Code - 2025-11-22, revised 2026-10-08 12:25:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\DependencyInjection;

use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use Dmstr\ApiPlatformUtils\DependencyInjection\Compiler\OpenApiCachePoolPass;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Dmstr\ApiPlatformUtils\OpenApi\OpenApiDocumentInvalidator;
use Dmstr\ApiPlatformUtils\Service\EmptyObjectPathResolver;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Parameter;
use Symfony\Component\DependencyInjection\Reference;

/**
 * DependencyInjection extension for API Platform Utils Bundle
 */
class ApiPlatformUtilsExtension extends Extension
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        // Store configuration as parameters
        $container->setParameter('dmstr_api_platform_utils.credential_encryption.enabled', $config['credential_encryption']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.credential_encryption.key', $config['credential_encryption']['key']);

        $container->setParameter('dmstr_api_platform_utils.relation_field_decorator.enabled', $config['relation_field_decorator']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.relation_field_decorator.api_prefix', $config['relation_field_decorator']['api_prefix']);
        $container->setParameter('dmstr_api_platform_utils.relation_field_decorator.decoration_priority', $config['relation_field_decorator']['decoration_priority']);
        // de-duplicated: list nodes of several config files are appended to each other
        $container->setParameter('dmstr_api_platform_utils.relation_field_decorator.label_property_candidates', array_values(array_unique($config['relation_field_decorator']['label_property_candidates'])));

        $container->setParameter('dmstr_api_platform_utils.hydra_operations.enabled', $config['hydra_operations']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.hydra_operations.api_prefix', $config['hydra_operations']['api_prefix']);
        $container->setParameter('dmstr_api_platform_utils.hydra_operations.event_priority', $config['hydra_operations']['event_priority']);
        $container->setParameter('dmstr_api_platform_utils.hydra_operations.filter_operations_by_security', $config['hydra_operations']['filter_operations_by_security']);

        $container->setParameter('dmstr_api_platform_utils.custom_operation_hydra.enabled', $config['custom_operation_hydra']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.custom_operation_hydra.api_prefix', $config['custom_operation_hydra']['api_prefix']);

        $container->setParameter('dmstr_api_platform_utils.hydra_documentation.enabled', $config['hydra_documentation']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.hydra_documentation.api_prefix', $config['hydra_documentation']['api_prefix']);

        $container->setParameter('dmstr_api_platform_utils.partial_uuid_item_provider.enabled', $config['partial_uuid_item_provider']['enabled']);

        $container->setParameter('dmstr_api_platform_utils.auto_order.enabled', $config['auto_order']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.auto_order.default_order', $config['auto_order']['default_order']);

        $container->setParameter('dmstr_api_platform_utils.stable_order.enabled', $config['stable_order']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.relation_labels.enabled', $config['relation_labels']['enabled']);

        $container->setParameter('dmstr_api_platform_utils.schema_default_cleanup.enabled', $config['schema_default_cleanup']['enabled']);
        $container->setParameter('dmstr_api_platform_utils.empty_objects.enabled', $config['empty_objects']['enabled']);

        $filterOperationsBySecurity = $this->resolveFilterOperationsBySecurity($config);
        $showObjectDependentOperations = $this->resolveShowObjectDependentOperations($config, $container);
        $container->setParameter('dmstr_api_platform_utils.discovery.filter_operations_by_security', $filterOperationsBySecurity);
        $container->setParameter('dmstr_api_platform_utils.discovery.show_object_dependent_operations', $showObjectDependentOperations);
        // kept for 0.9.0 consumers, holding the effective values
        $container->setParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security', $filterOperationsBySecurity);
        $container->setParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations', $showObjectDependentOperations);
        $container->setParameter('dmstr_api_platform_utils.openapi.cache_lifetime', $config['openapi']['cache_lifetime']);

        // Load service definitions
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.yaml');

        // Conditionally load the partial UUID item provider decorator.
        // Loaded only when explicitly enabled, so the default install does
        // not change item-lookup semantics for existing bundle consumers.
        if ($config['partial_uuid_item_provider']['enabled']) {
            $loader->load('services_partial_uuid.yaml');
        }

        // Conditionally load the auto-order metadata factory. Off by default:
        // it adds query parameters to every Doctrine GetCollection operation.
        if ($config['auto_order']['enabled']) {
            if (!class_exists(SortFilter::class)) {
                throw new InvalidConfigurationException('dmstr_api_platform_utils.auto_order requires API Platform >= 4.3 (ApiPlatform\\Doctrine\\Orm\\Filter\\SortFilter with nested property support).');
            }
            $loader->load('services_auto_order.yaml');
        }

        // Conditionally load the tie-breaker query extension. Off by default:
        // it changes the ORDER BY of every Doctrine collection query.
        if ($config['stable_order']['enabled']) {
            $loader->load('services_stable_order.yaml');
        }

        // Conditionally load the relation label normalizer. Off by default:
        // it changes the shape of relation values in collection responses.
        if ($config['relation_labels']['enabled']) {
            $loader->load('services_relation_labels.yaml');
        }

        // On by default: it only removes defaults the schema itself rejects.
        if ($config['schema_default_cleanup']['enabled']) {
            $loader->load('services_schema_default_cleanup.yaml');
        }

        // On by default: an empty map becomes {} where the schema says
        // object, so the response matches the resource's own schema.
        if ($config['empty_objects']['enabled']) {
            $loader->load('services_empty_objects.yaml');
            $container->getDefinition(EmptyObjectPathResolver::class)
                ->setArgument('$buildId', new Parameter('container.build_id'));

            // Debug: schemas change without a container rebuild (edited
            // schema files), so the paths live for one process only.
            if ($container->hasParameter('kernel.debug') && $container->getParameter('kernel.debug')) {
                $container->setDefinition(
                    'dmstr_api_platform_utils.cache.empty_objects',
                    new Definition(ArrayAdapter::class, [0, false]),
                );
            }
        }

        // On by default: filters the discovery documents (OpenAPI document,
        // Hydra documentation, entrypoint) per caller. Switched off, none of
        // their services is registered.
        if ($filterOperationsBySecurity) {
            $loader->load('services_discovery_filter.yaml');
            $loader->load('services_openapi_filter.yaml');
            $loader->load('services_hydra_filter.yaml');
            $loader->load('services_entrypoint_filter.yaml');

            if ($config['openapi']['cache_lifetime'] > 0) {
                // Resolved at runtime: the dumped container receives the
                // build id as a constructor parameter, it does not exist
                // while the container is compiled.
                $container->getDefinition(OpenApiDocumentCache::class)
                    ->setArgument('$buildId', new Parameter('container.build_id'));
                // the invalidator acts only while there is a cache
                $container->getDefinition(OpenApiDocumentInvalidator::class)
                    ->setArgument('$pool', new Reference(OpenApiDocumentCache::POOL));

                $cachePool = $config['openapi']['cache_pool'];
                if (null !== $cachePool) {
                    // the consumer's pool replaces the bundle's own; the
                    // pool id stays the one handle (OpenApiCachePoolPass
                    // checks it is tag-aware once all services are known)
                    $container->removeDefinition(OpenApiDocumentCache::POOL);
                    $container->removeDefinition(OpenApiDocumentCache::INNER_POOL);
                    $container->setAlias(OpenApiDocumentCache::POOL, $cachePool);
                    $container->setParameter(OpenApiCachePoolPass::CONFIGURED_POOL, $cachePool);
                }
            } else {
                // cache disabled: the factory gets no cache collaborator
                $container->removeDefinition(OpenApiDocumentCache::class);
                $container->removeDefinition(OpenApiDocumentCache::POOL);
                $container->removeDefinition(OpenApiDocumentCache::INNER_POOL);
            }
        }
    }

    /**
     * Effective discovery.filter_operations_by_security: discovery ?? openapi
     * (deprecated alias) ?? true. The switch decides at build time which
     * services are registered, so an env placeholder (a string in a boolean
     * node) could never take effect and fails the build.
     *
     * @param array<string, mixed> $config
     */
    private function resolveFilterOperationsBySecurity(array $config): bool
    {
        $key = 'filter_operations_by_security';
        foreach (['discovery', 'openapi'] as $section) {
            if (\array_key_exists($key, $config[$section]) && !\is_bool($config[$section][$key])) {
                throw new InvalidConfigurationException(\sprintf('"%s" cannot be set from an environment variable or another runtime value: it decides at container build time which services are registered, a runtime value would never take effect. Set it to true or false.', self::path($section, $key)));
            }
        }

        $new = $config['discovery'][$key] ?? null;
        $old = $config['openapi'][$key] ?? null;
        if (null !== $new && null !== $old && $new !== $old) {
            throw self::contradiction($key, $old, $new);
        }

        return $new ?? $old ?? true;
    }

    /**
     * Effective discovery.show_object_dependent_operations: discovery ??
     * openapi (deprecated alias) ?? true. A runtime parameter, so an env
     * placeholder is allowed. When both keys are set they must be provably
     * equal at build time: identical literals or identical placeholders.
     *
     * @param array<string, mixed> $config
     */
    private function resolveShowObjectDependentOperations(array $config, ContainerBuilder $container): bool|string
    {
        $key = 'show_object_dependent_operations';
        $new = $config['discovery'][$key] ?? null;
        $old = $config['openapi'][$key] ?? null;
        if (null !== $new && null !== $old && $new !== $old) {
            if (\is_bool($new) && \is_bool($old)) {
                throw self::contradiction($key, $old, $new);
            }

            throw new InvalidConfigurationException(\sprintf('Ambiguous configuration: "%s" (deprecated) is %s and "%s" is %s; with an environment variable involved they cannot be proven equal at container build time. Set only "%s".', self::path('openapi', $key), self::describe($old, $container), self::path('discovery', $key), self::describe($new, $container), self::path('discovery', $key)));
        }

        return $new ?? $old ?? true;
    }

    private static function contradiction(string $key, bool $old, bool $new): InvalidConfigurationException
    {
        return new InvalidConfigurationException(\sprintf('Contradictory configuration: "%s" (deprecated) is %s, but "%s" is %s. Set only "%s".', self::path('openapi', $key), var_export($old, true), self::path('discovery', $key), var_export($new, true), self::path('discovery', $key)));
    }

    private static function path(string $section, string $key): string
    {
        return 'dmstr_api_platform_utils.' . $section . '.' . $key;
    }

    private static function describe(bool|string $value, ContainerBuilder $container): string
    {
        if (\is_bool($value)) {
            return var_export($value, true);
        }

        return '"' . $container->resolveEnvPlaceholders($value, '%%env(%s)%%') . '"';
    }

    public function getAlias(): string
    {
        return 'dmstr_api_platform_utils';
    }
}

// - revised 2026-11-30 (openapi section: OpenAPI document filter)
// - revised 2026-11-30 (openapi.cache_lifetime, OpenAPI document cache)
// - revised 2026-11-30 (discovery switches, deprecated openapi aliases, contradiction and env checks)
