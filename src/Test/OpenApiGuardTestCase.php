<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Ready-made OpenAPI guard test: extend it in the app's test suite and
 * implement {@see OpenApiGuardTrait::openApiGuardCallers()}; override the
 * other `openApiGuard*()` methods to change the defaults. The kernel comes
 * from `KERNEL_CLASS` as in every WebTestCase.
 *
 * WARNING: sends real GET requests to the app's test kernel, and real
 * writing requests with all side effects once
 * {@see OpenApiGuardTrait::openApiGuardWritingMethods()} returns methods.
 */
abstract class OpenApiGuardTestCase extends WebTestCase
{
    use OpenApiGuardTrait;

    public function testDocumentedOperationsAreExecutable(): void
    {
        $this->assertOpenApiGuard();
    }
}
