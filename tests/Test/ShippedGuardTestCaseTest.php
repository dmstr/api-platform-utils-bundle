<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Test;

use Dmstr\ApiPlatformUtils\Test\OpenApiGuardTestCase;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\GuardTestKernel;

/**
 * Uses the shipped abstract test case exactly as an app would: kernel
 * class, callers, nothing else. Its inherited test runs against the
 * consistent fixture (environment `test`).
 */
final class ShippedGuardTestCaseTest extends OpenApiGuardTestCase
{
    protected static function getKernelClass(): string
    {
        return GuardTestKernel::class;
    }

    protected function openApiGuardCallers(): array
    {
        return [
            'anonymous' => [],
            'user' => ['PHP_AUTH_USER' => 'user', 'PHP_AUTH_PW' => 'user'],
            'admin' => ['PHP_AUTH_USER' => 'admin', 'PHP_AUTH_PW' => 'admin'],
        ];
    }
}
