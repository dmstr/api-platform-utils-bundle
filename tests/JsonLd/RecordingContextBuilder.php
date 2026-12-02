<?php
// file generated with AI assistance: Claude Code - 2026-12-02 12:38:48 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\JsonLd;

use ApiPlatform\JsonLd\AnonymousContextBuilderInterface;
use ApiPlatform\JsonLd\OperationContextBuilderInterface;
use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\UrlGeneratorInterface;

/**
 * Inner context builder that records each call with the arguments it
 * actually received and returns the method name.
 */
final class RecordingContextBuilder implements AnonymousContextBuilderInterface, OperationContextBuilderInterface
{
    /** @var list<array{0: string, 1: list<mixed>}> */
    public array $calls = [];

    public function getBaseContext(int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return [__FUNCTION__];
    }

    public function getEntrypointContext(int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return [__FUNCTION__];
    }

    public function getResourceContext(string $resourceClass, int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return [__FUNCTION__];
    }

    public function getResourceContextUri(string $resourceClass, ?int $referenceType = null): string
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return __FUNCTION__;
    }

    public function getAnonymousResourceContext(object $object, array $context = [], int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return [__FUNCTION__];
    }

    public function getResourceContextUriFromOperation(HttpOperation $operation, ?int $referenceType = null): string
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return __FUNCTION__;
    }

    public function getResourceContextFromOperation(HttpOperation $operation, string $resourceClass, int $referenceType = UrlGeneratorInterface::ABS_PATH): array
    {
        $this->calls[] = [__FUNCTION__, \func_get_args()];

        return [__FUNCTION__];
    }
}
