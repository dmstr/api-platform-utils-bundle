<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\GuardCall;
use Dmstr\ApiPlatformUtils\Test\GuardReport;
use Dmstr\ApiPlatformUtils\Test\GuardViolation;
use Dmstr\ApiPlatformUtils\Test\ViolationKind;
use PHPUnit\Framework\TestCase;

final class GuardReportTest extends TestCase
{
    public function testEmptyReportIsClean(): void
    {
        $report = new GuardReport();

        self::assertTrue($report->isClean());
        self::assertSame([], $report->violations());
        self::assertSame([], $report->calls());
    }

    public function testFailureMessageListsEveryViolation(): void
    {
        $report = new GuardReport();
        $report->addCall(new GuardCall('anonymous', 'GET', '/api/things', '/api/things', 200));
        $report->addViolation(new GuardViolation(
            ViolationKind::Forbidden,
            new GuardCall('user', 'GET', '/api/things/{id}', '/api/things/abc', 403),
            'Access Denied.',
        ));
        $report->addViolation(new GuardViolation(
            ViolationKind::ServerError,
            new GuardCall('admin', 'DELETE', '/api/things/{id}', '/api/things/abc', 500),
        ));
        $report->addViolation(new GuardViolation(
            ViolationKind::DocumentUnavailable,
            new GuardCall('admin', 'GET', '/api/docs.jsonopenapi', '/api/docs.jsonopenapi', 404),
        ));

        self::assertFalse($report->isClean());
        self::assertCount(3, $report->violations());
        self::assertCount(1, $report->violationsOfKind(ViolationKind::Forbidden));

        $message = $report->failureMessage();
        self::assertStringContainsString('3 violation(s)', $message);
        self::assertStringContainsString('[forbidden] user: GET /api/things/{id} -> 403 (requested /api/things/abc): Access Denied.', $message);
        self::assertStringContainsString('[server error] admin: DELETE /api/things/{id} -> 500 (requested /api/things/abc)', $message);
        self::assertStringContainsString('[document unavailable] admin: GET /api/docs.jsonopenapi -> 404', $message);
    }

    public function testSkippedCallerIsNoViolation(): void
    {
        $report = new GuardReport();
        $report->skipCaller('anonymous', 401);

        self::assertTrue($report->isClean());
        self::assertSame(['anonymous' => 401], $report->skippedCallers());
    }

    public function testStatusOfLooksUpACall(): void
    {
        $report = new GuardReport();
        $report->addCall(new GuardCall('user', 'GET', '/api/things/{id}', '/api/things/abc', 404));

        self::assertSame(404, $report->statusOf('user', 'GET /api/things/{id}'));
        self::assertNull($report->statusOf('admin', 'GET /api/things/{id}'));
    }
}
