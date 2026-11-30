<?php
// file generated with AI assistance: Claude Code - 2025-11-22, revised 2026-10-08 12:25:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\DependencyInjection;

use ApiPlatform\Doctrine\Orm\Filter\SortFilter;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\OpenApiDocumentCache;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Parameter;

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

        $container->setParameter('dmstr_api_platform_utils.openapi.filter_operations_by_security', $config['openapi']['filter_operations_by_security']);
        $container->setParameter('dmstr_api_platform_utils.openapi.show_object_dependent_operations', $config['openapi']['show_object_dependent_operations']);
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

        // On by default: filters the OpenAPI document per caller. Switched
        // off, none of its services is registered.
        if ($config['openapi']['filter_operations_by_security']) {
            $loader->load('services_openapi_filter.yaml');

            if ($config['openapi']['cache_lifetime'] > 0) {
                // Resolved at runtime: the dumped container receives the
                // build id as a constructor parameter, it does not exist
                // while the container is compiled.
                $container->getDefinition(OpenApiDocumentCache::class)
                    ->setArgument('$buildId', new Parameter('container.build_id'));
            } else {
                // cache disabled: the factory gets no cache collaborator
                $container->removeDefinition(OpenApiDocumentCache::class);
                $container->removeDefinition(OpenApiDocumentCache::POOL);
            }
        }
    }

    public function getAlias(): string
    {
        return 'dmstr_api_platform_utils';
    }
}

// - revised 2026-11-30 (openapi section: OpenAPI document filter)
// - revised 2026-11-30 (openapi.cache_lifetime, OpenAPI document cache)
