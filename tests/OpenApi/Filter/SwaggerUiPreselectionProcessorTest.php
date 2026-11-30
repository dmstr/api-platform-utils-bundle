<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\Metadata\Error;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\Operation as OpenApiOperation;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;
use ApiPlatform\State\ProcessorInterface;
use Dmstr\ApiPlatformUtils\OpenApi\Filter\SwaggerUiPreselectionProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class SwaggerUiPreselectionProcessorTest extends TestCase
{
    private const string ATTRIBUTE = '_api_requested_operation';

    /** @var list<mixed> requested operation as the inner processor saw it, per call */
    private array $seen = [];

    public function testDocumentedOperationStaysPreselected(): void
    {
        $requested = new GetCollection(name: '_api_/things{._format}_get_collection');
        $request = self::requestWith($requested);

        $this->processor()->process(self::document('api_things_get_collection'), new Get(), [], ['request' => $request]);

        self::assertSame([$requested], $this->seen);
    }

    public function testHiddenOperationIsNotPreselectedAndRestoredAfterwards(): void
    {
        $requested = new GetCollection(name: '_api_/memos{._format}_get_collection');
        $request = self::requestWith($requested);

        $result = $this->processor()->process(self::document('api_things_get_collection'), new Get(), [], ['request' => $request]);

        self::assertSame('rendered', $result);
        self::assertSame([null], $this->seen);
        self::assertSame($requested, $request->attributes->get(self::ATTRIBUTE));
    }

    public function testRequestedOperationIsRestoredWhenTheInnerProcessorThrows(): void
    {
        $requested = new GetCollection(name: 'hidden');
        $request = self::requestWith($requested);
        $inner = new class implements ProcessorInterface {
            public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
            {
                throw new \RuntimeException('inner');
            }
        };

        try {
            (new SwaggerUiPreselectionProcessor($inner))->process(self::document('other'), new Get(), [], ['request' => $request]);
            self::fail('exception expected');
        } catch (\RuntimeException $e) {
            self::assertSame('inner', $e->getMessage());
        }
        self::assertSame($requested, $request->attributes->get(self::ATTRIBUTE));
    }

    public function testErrorOperationIsPassedOnUnchanged(): void
    {
        $requested = new Error(name: '_api_errors_problem');
        $request = self::requestWith($requested);

        $this->processor()->process(self::document('other'), new Get(), [], ['request' => $request]);

        self::assertSame([$requested], $this->seen);
    }

    public function testOtherDataIsPassedOnUnchanged(): void
    {
        $requested = new GetCollection(name: 'hidden');
        $request = self::requestWith($requested);

        $this->processor()->process(['not' => 'openapi'], new Get(), [], ['request' => $request]);
        $this->processor()->process(self::document('other'), new Get(), [], []);

        self::assertSame([$requested], $this->seen);
    }

    private function processor(): SwaggerUiPreselectionProcessor
    {
        $inner = new class($this->seen) implements ProcessorInterface {
            /** @param list<mixed> $seen */
            public function __construct(private array &$seen)
            {
            }

            public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): mixed
            {
                $request = $context['request'] ?? null;
                if ($request instanceof Request) {
                    $this->seen[] = $request->attributes->get('_api_requested_operation');
                }

                return 'rendered';
            }
        };

        return new SwaggerUiPreselectionProcessor($inner);
    }

    private static function requestWith(Operation $requested): Request
    {
        $request = Request::create('/api/things', 'GET');
        $request->attributes->set(self::ATTRIBUTE, $requested);

        return $request;
    }

    private static function document(string $operationId): OpenApi
    {
        $paths = new Paths();
        $paths->addPath('/api/things', (new PathItem())->withGet(new OpenApiOperation(operationId: $operationId)));

        return new OpenApi(new Info('Test', '1.0.0'), [], $paths);
    }
}
