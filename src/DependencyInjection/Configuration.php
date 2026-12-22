<?php
// file generated with AI assistance: Claude Code - 2025-11-22, revised 2026-10-08 12:25:00 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Configuration for API Platform Utils Bundle
 */
class Configuration implements ConfigurationInterface
{
    /**
     * Deprecation of the openapi.* aliases of the discovery switches,
     * triggered only for a key that is set after all configs are merged.
     */
    public const string OPENAPI_ALIAS_DEPRECATION = 'The "%node%" option under "%path%" is deprecated, use "dmstr_api_platform_utils.discovery.%node%" instead; it will be removed in 0.13.0.';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('dmstr_api_platform_utils');
        $rootNode = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                // Credential Encryption
                ->arrayNode('credential_encryption')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Currently has no effect: the CredentialEncryption service is always registered and `key` is required either way.')
                        ->end()
                        ->scalarNode('key')
                            ->isRequired()
                            ->cannotBeEmpty()
                            ->info('Encryption key of exactly 32 raw bytes (SODIUM_CRYPTO_SECRETBOX_KEYBYTES). dmstr:generate-encryption-key prints one base64-encoded; decode it with the env processor, e.g. %env(base64:CREDENTIALS_ENCRYPTION_KEY)%.')
                        ->end()
                    ->end()
                ->end()

                // Relation Field Schema Decorator
                ->arrayNode('relation_field_decorator')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Currently has no effect: the relation field schema decorator is always registered and this value is not read.')
                        ->end()
                        ->scalarNode('api_prefix')
                            ->defaultValue('/api')
                            ->info('API prefix for collection paths')
                        ->end()
                        ->integerNode('decoration_priority')
                            ->defaultValue(10)
                            ->info('Currently has no effect: the decorator is registered at decoration priority 10 and this value is not read.')
                        ->end()
                        ->arrayNode('label_property_candidates')
                            ->scalarPrototype()->end()
                            ->defaultValue(['name', 'title', 'label', 'displayName', 'email'])
                            ->info('Property names to check for entity labels (in order of preference); also used by auto_order for the label of to-one relations')
                        ->end()
                    ->end()
                ->end()

                // Invalid property defaults in JSON schemas
                ->arrayNode('schema_default_cleanup')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Drop a property `default` from the JSON/OpenAPI schemas when the property schema itself rejects it (pattern, minLength, maxLength, enum), e.g. `default: ""` derived from `private string $slug = \'\'` next to a slug pattern')
                        ->end()
                    ->end()
                ->end()

                // Empty maps serialised as {} where the schema says object
                ->arrayNode('empty_objects')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Serialise an empty PHP array as `{}` instead of `[]` in JSON and JSON-LD responses wherever the output schema of the resource declares the property as `type: object` (JSON columns mapped to `array`). Decided by the schema alone, no attribute on the resource; empty lists stay `[]`.')
                        ->end()
                    ->end()
                ->end()

                // Discovery documents filtered per caller: OpenAPI document,
                // Hydra documentation and API entrypoint, switched together.
                // The booleans carry no default value so that an unset key
                // stays absent after the merge (ApiPlatformUtilsExtension
                // resolves discovery ?? openapi ?? true); the default is
                // stated in info() for config:dump-reference.
                ->arrayNode('discovery')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('filter_operations_by_security')
                            ->info('Default: true. Filter the discovery documents per caller: the OpenAPI document (/api/docs.jsonopenapi, Swagger UI), the Hydra documentation (/api/docs.jsonld) and the API entrypoint (/api). An operation is listed only if both its security expression and the matching firewall access_control rule allow the current token. Fails closed: operations with a security expression that cannot be evaluated (also without symfony/security-bundle or symfony/expression-language) are hidden. Without a main request (console export) the documents stay unfiltered. Decides at container build time which services are registered, so an environment variable is rejected.')
                        ->end()
                        ->booleanNode('show_object_dependent_operations')
                            ->info('Default: true. List operations whose security expression references object or previous_object (it cannot be decided without the object). false hides them. The access_control check applies to them either way. Read at runtime, an environment variable is allowed.')
                        ->end()
                    ->end()
                ->end()

                // OpenAPI document cache, plus the deprecated aliases of the
                // discovery switches
                ->arrayNode('openapi')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('filter_operations_by_security')
                            ->setDeprecated('dmstr/api-platform-utils-bundle', '0.10.0', self::OPENAPI_ALIAS_DEPRECATION)
                            ->info('Deprecated alias of discovery.filter_operations_by_security (default: true), removed in 0.13.0. Setting both keys to different values fails the container build.')
                        ->end()
                        ->booleanNode('show_object_dependent_operations')
                            ->setDeprecated('dmstr/api-platform-utils-bundle', '0.10.0', self::OPENAPI_ALIAS_DEPRECATION)
                            ->info('Deprecated alias of discovery.show_object_dependent_operations (default: true), removed in 0.13.0. Setting both keys to values that cannot be proven equal at build time fails the container build.')
                        ->end()
                        ->integerNode('cache_lifetime')
                            ->defaultValue(3600)
                            ->min(0)
                            ->info('Seconds the OpenAPI documents are kept in the bundle\'s cache pool (derived from cache.system), or in the pool set through openapi.cache_pool instead: the unfiltered document per base_url/spec_version and the filtered document per grant set (never per person). Entries are also invalidated by every container rebuild (container.build_id). 0 disables the cache.')
                        ->end()
                        ->scalarNode('cache_pool')
                            ->defaultNull()
                            ->info('Default: null (the bundle\'s own pool, derived from cache.system). Service id (without "@") of a tag-aware cache pool (Symfony\\Contracts\\Cache\\TagAwareCacheInterface, e.g. a FrameworkBundle pool with "tags: true") to keep the OpenAPI documents in, e.g. a storage shared by web and worker processes. The service dmstr_api_platform_utils.cache.openapi then points to it and the bundle\'s own pool is not registered. A pool that is not tag-aware fails the container build. Ignored while the cache is off (cache_lifetime: 0 or discovery filter off).')
                            ->validate()
                                ->ifTrue(static fn (mixed $value): bool => null !== $value && (!\is_string($value) || '' === $value || str_starts_with($value, '@')))
                                ->thenInvalid('Expected the service id of a tag-aware cache pool (a non-empty string without "@") or null, got %s.')
                            ->end()
                        ->end()
                    ->end()
                ->end()

                // Hydra Operations Subscriber
                ->arrayNode('hydra_operations')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Currently has no effect: the Hydra operations subscriber is always registered and this value is not read; filter_operations_by_security switches its filtering.')
                        ->end()
                        ->scalarNode('api_prefix')
                            ->defaultValue('/api')
                            ->info('API prefix for operation paths')
                        ->end()
                        ->integerNode('event_priority')
                            ->defaultValue(-10)
                            ->info('Currently has no effect: the subscriber listens on kernel.response at priority -10 and this value is not read.')
                        ->end()
                        ->booleanNode('filter_operations_by_security')
                            ->defaultTrue()
                            ->info('Omit operations from hydra:operation whose security expression does not grant access to the current token (requires symfony/security-bundle; operations without a security expression stay visible)')
                        ->end()
                    ->end()
                ->end()

                // Hydra Documentation Subscriber (patches /api/docs.jsonld)
                ->arrayNode('hydra_documentation')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Intended switch for the /api/docs.jsonld patch (prefixed hydra:expects/hydra:returns, @id / hydra:uriTemplate on every documented operation that is not a custom action). Currently has no effect: the subscriber is always registered and this value is not read.')
                        ->end()
                        ->scalarNode('api_prefix')
                            ->defaultValue('/api')
                            ->info('API prefix prepended when emitting @id / hydra:uriTemplate on documented operations that are not custom actions, at any path depth')
                        ->end()
                    ->end()
                ->end()

                // Custom Operation Hydra Factory
                ->arrayNode('custom_operation_hydra')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Intended switch for the custom action metadata: operations whose merged extraProperties carry custom_action: true (boolean) get @type=schema:Action in the Hydra documentation; the URI template plays no part. Currently has no effect: the factory is always registered and this value is not read.')
                        ->end()
                        ->scalarNode('api_prefix')
                            ->defaultValue('/api')
                            ->info('API prefix prepended when emitting @id / hydra:uriTemplate on custom actions')
                        ->end()
                    ->end()
                ->end()

                // Auto-generated order[<property>] parameters and default sort
                ->arrayNode('auto_order')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Generate order[<property>] query parameters (SortFilter) for the GetCollection operations of Doctrine ORM resources: sortable scalar fields and to-one relations via their label property (relation_field_decorator.label_property_candidates). Properties with an explicit #[ApiFilter(OrderFilter::class)] are left alone; #[AutoOrder] restricts or disables it per class. Requires API Platform >= 4.3.')
                        ->end()
                        ->arrayNode('default_order')
                            ->info('Default sort for GetCollection operations without an own `order`: the first property that is sortable on the resource wins, e.g. {name: ASC, createdAt: DESC}. Empty map = no default sort (API Platform orders by identifier).')
                            ->useAttributeAsKey('property')
                            ->normalizeKeys(false)
                            ->performNoDeepMerging()
                            ->scalarPrototype()
                                ->beforeNormalization()
                                    ->ifString()
                                    ->then(static fn (string $v): string => strtoupper($v))
                                ->end()
                                ->validate()
                                    ->ifNotInArray(['ASC', 'DESC'])
                                    ->thenInvalid('Invalid sort direction %s, expected ASC or DESC.')
                                ->end()
                            ->end()
                            ->defaultValue(['name' => 'ASC', 'createdAt' => 'DESC'])
                        ->end()
                    ->end()
                ->end()

                // Labels of to-one relations embedded in collection responses
                ->arrayNode('relation_labels')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Embed {"@id": <iri>, <label>: <value>} instead of the plain IRI for to-one relations in JSON-LD collection responses, so lists can show the related record by name. The label property is the one announced as x-label-property (relation_field_decorator.label_property_candidates). Item responses keep plain IRIs. Costs one query per distinct related row and page unless fetch-joined.')
                        ->end()
                    ->end()
                ->end()

                // Tie-breaker for stable pagination
                ->arrayNode('stable_order')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Append ORDER BY <identifier> ASC to Doctrine ORM collection queries whose ORDER BY does not contain the identifier, so that paging over a non-unique sort column is stable. Skipped for composite/foreign identifiers and GROUP BY queries.')
                        ->end()
                    ->end()
                ->end()

                // Partial UUID Item Provider
                ->arrayNode('partial_uuid_item_provider')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('Decorate the Doctrine ORM item provider so that {id} URI variables are resolved as full OR partial UUIDs project-wide. Convenience layer — full UUIDs still take the fast indexed path. Off by default to avoid surprising existing consumers.')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}

// - revised 2026-11-30 (openapi section: OpenAPI document filter)
// - revised 2026-11-30 (openapi.cache_lifetime)
// - revised 2026-11-30 (discovery section, deprecated openapi aliases without default values)
