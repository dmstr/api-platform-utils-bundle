<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\DocumentedOperation;
use Dmstr\ApiPlatformUtils\Test\OperationSelection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OperationSelectionTest extends TestCase
{
    public function testDefaultSelectsGetOnly(): void
    {
        $selection = new OperationSelection();

        self::assertTrue($selection->selects(new DocumentedOperation('GET', '/api/things')));
        foreach (['HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'TRACE'] as $method) {
            self::assertFalse($selection->selects(new DocumentedOperation($method, '/api/things')), $method);
        }
    }

    public function testHeadCanBeAddedAsReadingMethod(): void
    {
        $selection = new OperationSelection(readingMethods: ['GET', 'head']);

        self::assertTrue($selection->selects(new DocumentedOperation('HEAD', '/api/things')));
        self::assertFalse($selection->selects(new DocumentedOperation('POST', '/api/things')));
    }

    public function testWritingMethodsAreSelectedOnlyWhenOptedIn(): void
    {
        $selection = new OperationSelection(writingMethods: ['POST', 'delete']);

        self::assertTrue($selection->selects(new DocumentedOperation('GET', '/api/things')));
        self::assertTrue($selection->selects(new DocumentedOperation('POST', '/api/things')));
        self::assertTrue($selection->selects(new DocumentedOperation('DELETE', '/api/things/{id}')));
        self::assertFalse($selection->selects(new DocumentedOperation('PATCH', '/api/things/{id}')));
    }

    /**
     * @return iterable<string, array{list<string>, list<string>}>
     */
    public static function misplacedMethods(): iterable
    {
        yield 'writing method as reading' => [['GET', 'POST'], []];
        yield 'reading method as writing' => [['GET'], ['GET']];
        yield 'OPTIONS as reading' => [['OPTIONS'], []];
        yield 'unknown method as writing' => [['GET'], ['PURGE']];
    }

    /**
     * @param list<string> $reading
     * @param list<string> $writing
     */
    #[DataProvider('misplacedMethods')]
    public function testMisplacedMethodIsRejected(array $reading, array $writing): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new OperationSelection(readingMethods: $reading, writingMethods: $writing);
    }

    public function testExclusionMatchesMethodAndPathTemplate(): void
    {
        $selection = new OperationSelection(
            writingMethods: ['POST'],
            exclusions: ['GET /api/things/{id}', 'post /api/things'],
        );

        self::assertTrue($selection->isExcluded(new DocumentedOperation('GET', '/api/things/{id}')));
        self::assertTrue($selection->isExcluded(new DocumentedOperation('POST', '/api/things')));
        self::assertFalse($selection->isExcluded(new DocumentedOperation('GET', '/api/things')));
        self::assertFalse($selection->selects(new DocumentedOperation('GET', '/api/things/{id}')));
        self::assertTrue($selection->selects(new DocumentedOperation('GET', '/api/things')));
    }

    public function testWildcardExclusionCoversEveryMethodOfAPath(): void
    {
        $selection = new OperationSelection(writingMethods: ['POST'], exclusions: ['* /api/things']);

        self::assertFalse($selection->selects(new DocumentedOperation('GET', '/api/things')));
        self::assertFalse($selection->selects(new DocumentedOperation('POST', '/api/things')));
        self::assertTrue($selection->selects(new DocumentedOperation('GET', '/api/things/{id}')));
    }

    public function testMalformedExclusionIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new OperationSelection(exclusions: ['/api/things']);
    }
}
