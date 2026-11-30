<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\OpenApi\Filter;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\ResourceMetadataCollectionFactoryInterface;
use ApiPlatform\Metadata\Resource\Factory\ResourceNameCollectionFactoryInterface;
use ApiPlatform\OpenApi\Attributes\Webhook;
use ApiPlatform\OpenApi\Model\PathItem;
use ApiPlatform\OpenApi\OpenApi;
use Dmstr\ApiPlatformUtils\Service\OperationAccessDecider;
use Dmstr\ApiPlatformUtils\Service\OperationAccessMemo;
use Symfony\Component\HttpFoundation\Request;

/**
 * Computes the {@see GrantSet} of the current token for an OpenAPI document.
 *
 * An operation of the document stays visible only if both its `security`
 * expression and the firewall's `access_control` rule for its path and
 * method allow it. The rule, its fail-closed behaviour, the decision keys
 * and the known limits of the synthetic request are those of
 * {@see OperationAccessDecider}; this class maps the document onto API
 * Platform operations and collects the decision keys per path+method.
 * Decisions are shared within one {@see resolve()} call only.
 *
 * Paths of the document that have no API Platform operation (added by
 * other OpenAPI factory decorators) are decided by `access_control` alone.
 *
 * Mapping document path+method to API Platform operation follows
 * `ApiPlatform\OpenApi\Factory\OpenApiFactory::collectPaths()` (see
 * {@see OperationAccessDecider::pathOf()}). Operations with
 * `openapi: false`, without uri template and route name, or with a method
 * outside {@see PathItem::$methods} are skipped. The `operationId` is not
 * used, since it can be overridden. Several API Platform operations on the
 * same path+method must all be granted.
 *
 * Webhooks: operations whose `openapi` attribute is a {@see Webhook} are
 * mapped by webhook name and method and decided by their `security`
 * expression only. A webhook describes a request the API sends, not a path
 * the firewall serves, so `access_control` does not apply. Webhooks without
 * an API Platform operation are left in the document.
 */
class GrantSetResolver
{
    /** Path segment that replaces each `{placeholder}` of a document path in the synthetic request. */
    public const string PLACEHOLDER_SEGMENT = OperationAccessDecider::PLACEHOLDER_SEGMENT;

    public const string KEY_SECURITY = OperationAccessDecider::KEY_SECURITY;
    public const string KEY_SECURITY_OBJECT = OperationAccessDecider::KEY_SECURITY_OBJECT;
    public const string KEY_ACCESS_RULE = OperationAccessDecider::KEY_ACCESS_RULE;
    public const string KEY_ACCESS_REQUEST = OperationAccessDecider::KEY_ACCESS_REQUEST;

    /** @var array{paths: array<string, array<string, list<HttpOperation>>>, webhooks: array<string, array<string, list<HttpOperation>>>}|null */
    private ?array $operationIndex = null;

    public function __construct(
        private readonly ResourceNameCollectionFactoryInterface $resourceNameCollectionFactory,
        private readonly ResourceMetadataCollectionFactoryInterface $resourceMetadataCollectionFactory,
        private readonly OperationAccessDecider $accessDecider,
    ) {
    }

    /**
     * @param OpenApi $unfilteredDocument the document as the inner factories built it; it may contain paths without API Platform operation
     * @param Request $request            the real (main) request: host, port, scheme and client IP are used for `access_control`
     */
    public function resolve(OpenApi $unfilteredDocument, Request $request): GrantSet
    {
        $index = $this->operationIndex();
        $memo = new OperationAccessMemo();
        $pathKeys = [];
        $webhookKeys = [];

        foreach ($unfilteredDocument->getPaths()->getPaths() as $path => $pathItem) {
            $path = (string) $path;
            foreach (array_keys(PathItemOperations::of($pathItem)) as $method) {
                $keys = [];
                foreach ($index['paths'][$path][$method] ?? [] as $operation) {
                    $keys[] = $this->accessDecider->securityKey($operation, $memo);
                }
                $keys[] = $this->accessDecider->accessControlKey($path, $method, $request, $memo);
                $pathKeys[$path][$method] = array_values(array_filter($keys, static fn (?string $key): bool => null !== $key));
            }
        }

        foreach ($unfilteredDocument->getWebhooks() ?? [] as $name => $pathItem) {
            if (!$pathItem instanceof PathItem) {
                continue;
            }
            foreach (array_keys(PathItemOperations::of($pathItem)) as $method) {
                $operations = $index['webhooks'][(string) $name][$method] ?? null;
                if (null === $operations) {
                    continue;
                }
                $keys = [];
                foreach ($operations as $operation) {
                    $keys[] = $this->accessDecider->securityKey($operation, $memo);
                }
                $webhookKeys[(string) $name][$method] = array_values(array_filter($keys, static fn (?string $key): bool => null !== $key));
            }
        }

        return new GrantSet($memo->all(), $pathKeys, $webhookKeys);
    }

    /**
     * @return array{paths: array<string, array<string, list<HttpOperation>>>, webhooks: array<string, array<string, list<HttpOperation>>>}
     */
    private function operationIndex(): array
    {
        if (null !== $this->operationIndex) {
            return $this->operationIndex;
        }

        $index = ['paths' => [], 'webhooks' => []];
        foreach ($this->resourceNameCollectionFactory->create() as $resourceClass) {
            foreach ($this->resourceMetadataCollectionFactory->create($resourceClass) as $resource) {
                foreach ($resource->getOperations() ?? [] as $operation) {
                    if (!$operation instanceof HttpOperation) {
                        continue;
                    }
                    if (null === $operation->getUriTemplate() && null === $operation->getRouteName()) {
                        continue;
                    }

                    $openapi = $operation->getOpenapi();
                    if (false === $openapi) {
                        continue;
                    }

                    $method = strtoupper($operation->getMethod());
                    if (!\in_array($method, PathItem::$methods, true)) {
                        continue;
                    }

                    if (null === $operation->getClass() && null !== $resource->getClass()) {
                        $operation = $operation->withClass($resource->getClass());
                    }

                    if ($openapi instanceof Webhook) {
                        $index['webhooks'][(string) $openapi->getName()][$method][] = $operation;
                        continue;
                    }

                    $index['paths'][$this->accessDecider->pathOf($operation)][$method][] = $operation;
                }
            }
        }

        return $this->operationIndex = $index;
    }
}

// - revised 2026-11-30 (decision rule extracted to OperationAccessDecider)
