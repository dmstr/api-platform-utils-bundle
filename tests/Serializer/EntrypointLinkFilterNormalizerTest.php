<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:58:12 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Serializer;

use ApiPlatform\Documentation\Entrypoint;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\ResourceAccessCheckerInterface;
use ApiPlatform\Metadata\Resource\ResourceNameCollection;
use Dmstr\ApiPlatformUtils\Serializer\EntrypointLinkFilterNormalizer;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationSecurityEvaluator;
use Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter\OpenApiFilterFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Unit tests of {@see EntrypointLinkFilterNormalizer} with a real
 * {@see OperationAccessDecider} (no `access_control`), a stub access
 * checker that grants the expression `'allow'` only, and a fixed route
 * collection under `/api`.
 */
final class EntrypointLinkFilterNormalizerTest extends TestCase
{
    private const string NOTICE = 'App\\Notice';
    private const string SECRET = 'App\\Secret';
    private const string GAUGE = 'App\\Gauge';
    private const string REPORT = 'App\\Report';

    public function testJsonLdKeepsAllowedLinksAndTheAtMembers(): void
    {
        $result = $this->normalizer([
            '@context' => '/api/contexts/Entrypoint',
            '@id' => '/api',
            '@type' => 'Entrypoint',
            'notice' => '/api/notices',
            'secret' => '/api/secrets',
        ])->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertSame([
            '@context' => '/api/contexts/Entrypoint',
            '@id' => '/api',
            '@type' => 'Entrypoint',
            'notice' => '/api/notices',
        ], $result);
    }

    public function testHalKeepsSelfAndAllowedLinks(): void
    {
        $result = $this->normalizer(['_links' => [
            'self' => ['href' => '/api'],
            'notice' => ['href' => '/api/notices'],
            'secret' => ['href' => '/api/secrets'],
            'broken' => ['no-href' => '/api/notices'],
            'scalar' => '/api/notices',
        ]])->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonhal');

        self::assertSame(['_links' => [
            'self' => ['href' => '/api'],
            'notice' => ['href' => '/api/notices'],
        ]], $result);
    }

    public function testJsonApiKeepsSelfAndAllowedAbsoluteLinks(): void
    {
        $result = $this->normalizer(['links' => [
            'self' => 'http://localhost/api',
            'notice' => 'http://localhost/api/notices',
            'secret' => 'http://localhost/api/secrets',
        ]])->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonapi');

        self::assertSame(['links' => [
            'self' => 'http://localhost/api',
            'notice' => 'http://localhost/api/notices',
        ]], $result);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function droppedUrls(): iterable
    {
        yield 'operation denied' => ['/api/secrets'];
        yield 'no route' => ['/api/unknown'];
        yield 'skolem IRI' => ['/.well-known/genid/0b1c'];
        yield 'route of no API operation' => ['/api/health'];
        yield 'route without loadable operation' => ['/api/ghosts'];
        yield 'POST-only route' => ['/api/posts'];
        yield 'another GET operation on the same path denied' => ['/api/gauges'];
        yield 'foreign host' => ['http://elsewhere.example/api/notices'];
        yield 'relative URL' => ['api/notices'];
        yield 'empty URL' => [''];
    }

    #[DataProvider('droppedUrls')]
    public function testDropsLinksThatCannotBeFollowed(string $url): void
    {
        $result = $this->normalizer(['@id' => '/api', 'link' => $url, 'notice' => '/api/notices'])
            ->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertSame(['@id' => '/api', 'notice' => '/api/notices'], $result);
    }

    public function testDropsNonStringLinkValues(): void
    {
        $result = $this->normalizer(['@id' => '/api', 'odd' => ['/api/notices'], 'none' => null])
            ->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertSame(['@id' => '/api'], $result);
    }

    public function testKeepsTheLinkWhenAllOperationsOnThePathAreGranted(): void
    {
        $result = $this->normalizer(['@id' => '/api', 'gauge' => '/api/gauges'], reportSecurity: 'allow')
            ->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertSame(['@id' => '/api', 'gauge' => '/api/gauges'], $result);
    }

    public function testDropsEveryLinkWithoutCurrentRequest(): void
    {
        $normalizer = $this->normalizer(['links' => [
            'self' => 'http://localhost/api',
            'notice' => 'http://localhost/api/notices',
        ]], request: false);

        self::assertSame(['links' => ['self' => 'http://localhost/api']], $normalizer->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonapi'));
    }

    public function testStripsTheBaseUrlOfTheRequest(): void
    {
        $request = Request::create('http://localhost/index.php/api', 'GET', [], [], [], [
            'SCRIPT_NAME' => '/index.php',
            'SCRIPT_FILENAME' => '/srv/public/index.php',
        ]);
        self::assertSame('/index.php', $request->getBaseUrl());

        $result = $this->normalizer([
            '@id' => '/index.php/api',
            'notice' => '/index.php/api/notices',
            'absolute' => 'http://localhost/index.php/api/notices',
            'secret' => '/index.php/api/secrets',
            'outside' => '/api/notices',
        ], request: $request)->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertSame([
            '@id' => '/index.php/api',
            'notice' => '/index.php/api/notices',
            'absolute' => 'http://localhost/index.php/api/notices',
        ], $result);
    }

    public function testLeavesTheSharedRouterContextAlone(): void
    {
        $context = new RequestContext('/shared', 'POST', 'shared.example', 'https', 80, 443, '/shared/path', 'q=1');
        $before = clone $context;

        $this->normalizer(['@id' => '/api', 'notice' => '/api/notices', 'secret' => '/api/secrets'], context: $context)
            ->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld');

        self::assertEquals($before, $context);
    }

    public function testKeepsNoDecisionAcrossCalls(): void
    {
        $stack = new RequestStack();
        $normalizer = $this->normalizer(['@id' => '/api', 'notice' => '/api/notices'], request: $stack);

        $stack->push(Request::create('http://localhost/api'));
        self::assertArrayHasKey('notice', $normalizer->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld'));
        $stack->pop();

        // the same normalizer, now without request: nothing carried over
        self::assertSame(['@id' => '/api'], $normalizer->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld'));
    }

    public function testLeavesUnknownFormatsAndNonArraysAlone(): void
    {
        $document = ['secret' => '/api/secrets'];
        self::assertSame($document, $this->normalizer($document)->normalize(new Entrypoint(new ResourceNameCollection()), 'json'));

        $object = new \ArrayObject(['secret' => '/api/secrets']);
        self::assertSame($object, $this->normalizer($object)->normalize(new Entrypoint(new ResourceNameCollection()), 'jsonld'));
    }

    public function testForwardsSupportChecksAndNormalizeArguments(): void
    {
        $data = new Entrypoint(new ResourceNameCollection());
        $inner = $this->createMock(NormalizerInterface::class);
        $inner->expects(self::once())->method('normalize')->with($data, 'jsonhal', ['c' => 1])->willReturn(['_links' => ['self' => ['href' => '/api']]]);
        $inner->expects(self::once())->method('getSupportedTypes')->with('jsonhal')->willReturn([Entrypoint::class => true]);
        $inner->expects(self::once())->method('supportsNormalization')->with('data', 'jsonhal', ['c' => 1])->willReturn(true);

        $normalizer = new EntrypointLinkFilterNormalizer(
            $inner,
            new OperationAccessDecider(new OperationSecurityEvaluator()),
            OpenApiFilterFixture::metadataFactory([]),
            self::router(new RequestContext()),
            new RequestStack(),
        );

        self::assertSame([Entrypoint::class => true], $normalizer->getSupportedTypes('jsonhal'));
        self::assertTrue($normalizer->supportsNormalization('data', 'jsonhal', ['c' => 1]));
        self::assertSame(['_links' => ['self' => ['href' => '/api']]], $normalizer->normalize($data, 'jsonhal', ['c' => 1]));
    }

    /**
     * @param array<string, mixed>|\ArrayObject<string, mixed> $normalized what the inner normalizer returns
     * @param Request|RequestStack|false|null                   $request    null: `http://localhost/api`; false: no current request
     */
    private function normalizer(
        array|\ArrayObject $normalized,
        Request|RequestStack|false|null $request = null,
        string $reportSecurity = 'deny',
        ?RequestContext $context = null,
    ): EntrypointLinkFilterNormalizer {
        $inner = new class($normalized) implements NormalizerInterface {
            /**
             * @param array<string, mixed>|\ArrayObject<string, mixed> $normalized
             */
            public function __construct(private readonly array|\ArrayObject $normalized)
            {
            }

            public function normalize(mixed $data, ?string $format = null, array $context = []): array|string|int|float|bool|\ArrayObject|null
            {
                return $this->normalized;
            }

            public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
            {
                return true;
            }

            public function getSupportedTypes(?string $format): array
            {
                return ['*' => true];
            }
        };

        $stack = $request instanceof RequestStack ? $request : new RequestStack();
        if (!$request instanceof RequestStack && false !== $request) {
            $stack->push($request ?? Request::create('http://localhost/api'));
        }

        $accessChecker = new class implements ResourceAccessCheckerInterface {
            public function isGranted(string $resourceClass, string $expression, array $extraVariables = []): bool
            {
                return 'allow' === $expression;
            }
        };

        return new EntrypointLinkFilterNormalizer(
            $inner,
            new OperationAccessDecider(new OperationSecurityEvaluator($accessChecker)),
            OpenApiFilterFixture::metadataFactory([
                self::NOTICE => [self::collection(self::NOTICE, 'notices', '/notices', null)],
                self::SECRET => [self::collection(self::SECRET, 'secrets', '/secrets', 'deny')],
                self::GAUGE => [self::collection(self::GAUGE, 'gauges_open', '/gauges', null)],
                self::REPORT => [self::collection(self::REPORT, 'gauges_report', '/gauges', $reportSecurity)],
            ]),
            self::router($context ?? new RequestContext()),
            $stack,
        );
    }

    private static function collection(string $class, string $name, string $uriTemplate, ?string $security): HttpOperation
    {
        return new GetCollection(uriTemplate: $uriTemplate, name: $name, class: $class, routePrefix: '/api', security: $security);
    }

    private static function router(RequestContext $context): RouterInterface
    {
        $routes = new RouteCollection();
        $api = static fn (string $path, string $class, string $name, string $method = 'GET'): Route => new Route(
            $path,
            ['_api_resource_class' => $class, '_api_operation_name' => $name, '_format' => null],
            [],
            [],
            '',
            [],
            [$method],
        );
        $routes->add('notices', $api('/api/notices.{_format}', self::NOTICE, 'notices'));
        $routes->add('secrets', $api('/api/secrets.{_format}', self::SECRET, 'secrets'));
        // the matcher picks the granted one; its sibling on the same path decides
        $routes->add('gauges_open', $api('/api/gauges.{_format}', self::GAUGE, 'gauges_open'));
        $routes->add('gauges_report', $api('/api/gauges.{_format}', self::REPORT, 'gauges_report'));
        $routes->add('ghosts', $api('/api/ghosts.{_format}', self::NOTICE, 'no_such_operation'));
        $routes->add('posts', $api('/api/posts.{_format}', self::NOTICE, 'notices', 'POST'));
        $routes->add('health', new Route('/api/health', [], [], [], '', [], ['GET']));
        $routes->add('api_genid', new Route('/.well-known/genid/{id}', ['_api_respond' => true], [], [], '', [], ['GET', 'HEAD']));

        return new class($routes, $context) implements RouterInterface {
            public function __construct(private readonly RouteCollection $routes, private RequestContext $context)
            {
            }

            public function getRouteCollection(): RouteCollection
            {
                return $this->routes;
            }

            public function setContext(RequestContext $context): void
            {
                $this->context = $context;
            }

            public function getContext(): RequestContext
            {
                return $this->context;
            }

            public function generate(string $name, array $parameters = [], int $referenceType = self::ABSOLUTE_PATH): string
            {
                throw new \LogicException('not used');
            }

            public function match(string $pathinfo): array
            {
                throw new \LogicException('the shared matcher must not be used');
            }
        };
    }
}
