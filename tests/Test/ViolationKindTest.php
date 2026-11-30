<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\ViolationKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ViolationKindTest extends TestCase
{
    /**
     * @return iterable<string, array{int, ?ViolationKind}>
     */
    public static function statuses(): iterable
    {
        yield '200 ok' => [200, null];
        yield '201 created' => [201, null];
        yield '204 no content' => [204, null];
        yield '302 redirect' => [302, null];
        yield '400 bad request' => [400, null];
        yield '401 unauthenticated' => [401, null];
        yield '403 forbidden' => [403, ViolationKind::Forbidden];
        yield '404 dummy id' => [404, null];
        yield '405 method not allowed' => [405, null];
        yield '415 unsupported media type' => [415, null];
        yield '422 validation' => [422, null];
        yield '500 server error' => [500, ViolationKind::ServerError];
        yield '503 unavailable' => [503, ViolationKind::ServerError];
    }

    #[DataProvider('statuses')]
    public function testJudgesStatus(int $status, ?ViolationKind $expected): void
    {
        self::assertSame($expected, ViolationKind::forStatus($status));
    }
}
