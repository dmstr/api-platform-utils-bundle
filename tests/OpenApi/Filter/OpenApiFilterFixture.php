<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\ResourceMetadataCollection;
use ApiPlatform\Metadata\Resource\ResourceNameCollection;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use ApiPlatform\OpenApi\Model\Components;
use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\MediaType;
use ApiPlatform\OpenApi\Model\Operation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\Model\Response;
use ApiPlatform\OpenApi\Model\Tag;
use ApiPlatform\OpenApi\OpenApi;
use ApiPlatform\OpenApi\Serializer\OpenApiNormalizer;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSetResolver;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMapInterface;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

/**
 * Resources, OpenAPI document and access_control rules shared by the
 * filter tests. Role names are test data; the filter is role-neutral.
 *
 * | path                 | method | security expression              | access_control |
 * |----------------------|--------|----------------------------------|----------------|
 * | /api/things          | GET    | -                                | public         |
 * | /api/things          | POST   | is_granted('ROLE_ADMIN')         | public         |
 * | /api/things/{id}     | GET    | is_granted('IS_AUTHENTICATED')   | public         |
 * | /api/things/{id}     | DELETE | is_granted('ROLE_ADMIN')         | public         |
 * | /api/secrets         | GET    | is_granted('ROLE_ADMIN')         | public         |
 * | /api/secrets/{id}    | GET    | is_granted('ROLE_ADMIN')         | public         |
 * | /api/reports         | GET    | is_granted('IS_AUTHENTICATED')   | ROLE_ADMIN     |
 * | /api/health          | GET    | (no API Platform operation)      | public         |
 * | /api/admin/stats     | GET    | (no API Platform operation)      | ROLE_ADMIN     |
 */
final class OpenApiFilterFixture
{
    public const string THING = 'Fixture\\Thing';
    public const string SECRET = 'Fixture\\Secret';
    public const string REPORT = 'Fixture\\Report';

    public const string ADMIN = "is_granted('ROLE_ADMIN')";
    public const string AUTHENTICATED = "is_granted('IS_AUTHENTICATED')";

    /**
     * @return array<class-string|string, list<HttpOperation>>
     */
    public static function operations(): array
    {
        return [
            self::THING => [
                new GetCollection(uriTemplate: '/things{._format}', shortName: 'Thing', class: self::THING, name: 'thing_list', routePrefix: '/api'),
                new Post(uriTemplate: '/things{._format}', shortName: 'Thing', class: self::THING, name: 'thing_create', routePrefix: '/api', security: self::ADMIN),
                new Get(uriTemplate: '/things/{id}{._format}', shortName: 'Thing', class: self::THING, name: 'thing_get', routePrefix: '/api', security: self::AUTHENTICATED),
                new Delete(uriTemplate: '/things/{id}{._format}', shortName: 'Thing', class: self::THING, name: 'thing_delete', routePrefix: '/api', security: self::ADMIN),
            ],
            self::SECRET => [
                new GetCollection(uriTemplate: '/secrets{._format}', shortName: 'Secret', class: self::SECRET, name: 'secret_list', routePrefix: '/api', security: self::ADMIN),
                new Get(uriTemplate: '/secrets/{id}{._format}', shortName: 'Secret', class: self::SECRET, name: 'secret_get', routePrefix: '/api', security: self::ADMIN),
            ],
            self::REPORT => [
                new GetCollection(uriTemplate: '/reports{._format}', shortName: 'Report', class: self::REPORT, name: 'report_list', routePrefix: '/api', security: self::AUTHENTICATED),
            ],
        ];
    }

    /**
     * @return list<array{0: string, 1: list<string>}>
     */
    public static function accessRules(): array
    {
        return [
            ['^/api/admin', ['ROLE_ADMIN']],
            ['^/api/reports', ['ROLE_ADMIN']],
            ['^/api', ['PUBLIC_ACCESS']],
        ];
    }

    /**
     * @param array<string, list<HttpOperation>>|null $operations
     */
    public static function resolver(
        SecurityStack|ResourceAccessCheckerInterface|null $security,
        ?array $operations = null,
        bool $showObjectDependentOperations = true,
        ?AccessMapInterface $accessMap = null,
        bool $withAccessControl = true,
        ?RouterInterface $router = null,
    ): GrantSetResolver {
        $operations ??= self::operations();
        $stack = $security instanceof SecurityStack ? $security : null;
        $accessChecker = $security instanceof SecurityStack ? $security->resourceAccessChecker : $security;

        if ($withAccessControl && null !== $stack) {
            $accessMap ??= SecurityStack::accessMap(self::accessRules());
        } else {
            $accessMap = null;
        }

        return new GrantSetResolver(
            self::nameFactory(array_keys($operations)),
            self::metadataFactory($operations),
            new OperationAccessDecider(
                new OperationSecurityEvaluator($accessChecker),
                $showObjectDependentOperations,
                $router,
                $accessMap,
                null !== $accessMap ? $stack?->accessDecisionManager : null,
                $stack?->tokenStorage,
            ),
        );
    }

    /**
     * @param list<string> $classes
     */
    public static function nameFactory(array $classes): ResourceNameCollectionFactoryInterface
    {
        return new class($classes) implements ResourceNameCollectionFactoryInterface {
            /** @param list<string> $classes */
            public function __construct(private readonly array $classes)
            {
            }

            public function create(): ResourceNameCollection
            {
                return new ResourceNameCollection($this->classes);
            }
        };
    }

    /**
     * @param array<string, list<HttpOperation>> $operations
     */
    public static function metadataFactory(array $operations): ResourceMetadataCollectionFactoryInterface
    {
        return new class($operations) implements ResourceMetadataCollectionFactoryInterface {
            /** @param array<string, list<HttpOperation>> $operations */
            public function __construct(private readonly array $operations)
            {
            }

            public function create(string $resourceClass): ResourceMetadataCollection
            {
                $operations = [];
                foreach ($this->operations[$resourceClass] ?? [] as $operation) {
                    $operations[$operation->getName()] = $operation;
                }

                return new ResourceMetadataCollection($resourceClass, [
                    new ApiResource(class: $resourceClass, operations: $operations),
                ]);
            }
        };
    }

    /**
     * The document as API Platform (plus one foreign decorator adding
     * /api/health and /api/admin/stats) would build it for the fixture.
     */
    public static function document(): OpenApi
    {
        $paths = new Paths();
        $paths->addPath('/api/things', new PathItem(
            get: self::operation('thing_list', 'Thing', 'Thing.jsonld'),
            post: self::operation('thing_create', 'Thing', 'Thing.jsonld'),
        ));
        $paths->addPath('/api/things/{id}', new PathItem(
            get: self::operation('thing_get', 'Thing', 'Thing.jsonld'),
            delete: self::operation('thing_delete', 'Thing', null),
        ));
        $paths->addPath('/api/secrets', new PathItem(get: self::operation('secret_list', 'Secret', 'Secret.jsonld')));
        $paths->addPath('/api/secrets/{id}', new PathItem(get: self::operation('secret_get', 'Secret', 'Secret.jsonld')));
        $paths->addPath('/api/reports', new PathItem(get: self::operation('report_list', 'Report', 'Report')));
        $paths->addPath('/api/health', new PathItem(get: self::operation('health', 'Health', null)));
        $paths->addPath('/api/admin/stats', new PathItem(get: self::operation('admin_stats', 'Stats', null)));

        $schemas = new \ArrayObject([
            'Thing' => self::schema(['type' => 'object', 'properties' => ['shared' => ['$ref' => '#/components/schemas/Shared']]]),
            'Thing.jsonld' => self::schema(['allOf' => [['$ref' => '#/components/schemas/Thing']]]),
            'Secret' => self::schema(['type' => 'object', 'properties' => [
                'owner' => ['type' => 'array', 'items' => ['$ref' => '#/components/schemas/Secret.Owner']],
                'shared' => ['$ref' => '#/components/schemas/Shared'],
            ]]),
            'Secret.jsonld' => self::schema(['allOf' => [['$ref' => '#/components/schemas/Secret']]]),
            'Secret.Owner' => self::schema(['oneOf' => [['$ref' => '#/components/schemas/Secret.OwnerName']]]),
            'Secret.OwnerName' => self::schema(['type' => 'string']),
            'Report' => self::schema(['type' => 'object']),
            'Shared' => self::schema(['type' => 'object']),
            'Problem' => self::schema(['type' => 'object', 'properties' => ['detail' => ['$ref' => '#/components/schemas/ProblemDetail']]]),
            'ProblemDetail' => self::schema(['type' => 'string']),
        ]);

        $components = new Components(
            $schemas,
            new \ArrayObject(['Problem' => new Response('Problem', new \ArrayObject(['application/problem+json' => new MediaType(new \ArrayObject(['$ref' => '#/components/schemas/Problem']))]))]),
            null,
            null,
            null,
            null,
            new \ArrayObject(['JWT' => new \ArrayObject(['type' => 'http', 'scheme' => 'bearer'])]),
        );

        return new OpenApi(
            new Info('Fixture API', '1.0.0'),
            [],
            $paths,
            $components,
            [['JWT' => []]],
            [new Tag('Thing'), new Tag('Secret'), new Tag('Report'), new Tag('Health'), new Tag('Stats')],
        );
    }

    public static function operation(string $operationId, string $tag, ?string $schema): Operation
    {
        $content = null === $schema
            ? null
            : new \ArrayObject(['application/ld+json' => new MediaType(new \ArrayObject(['$ref' => '#/components/schemas/' . $schema]))]);

        return new Operation(
            operationId: $operationId,
            tags: [$tag],
            responses: ['200' => new Response('OK', $content)],
            summary: $operationId,
        );
    }

    /**
     * @param array<string, mixed> $definition
     */
    public static function schema(array $definition): \ArrayObject
    {
        return new \ArrayObject($definition);
    }

    /**
     * @return list<string> "METHOD path" of every operation in the document, sorted
     */
    public static function operationList(OpenApi $document): array
    {
        $list = [];
        foreach ($document->getPaths()->getPaths() as $path => $pathItem) {
            foreach (PathItem::$methods as $method) {
                $getter = 'get' . ucfirst(strtolower($method));
                if (null !== $pathItem->{$getter}()) {
                    $list[] = $method . ' ' . $path;
                }
            }
        }
        sort($list);

        return $list;
    }

    /**
     * The document serialized the way API Platform serves it.
     */
    public static function json(OpenApi $document): string
    {
        $normalizer = new OpenApiNormalizer(new Serializer([new ObjectNormalizer()], [new JsonEncoder()]));

        return json_encode($normalizer->normalize($document, OpenApiNormalizer::FORMAT), \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }
}

// - revised 2026-11-30 (resolver takes an OperationAccessDecider)
