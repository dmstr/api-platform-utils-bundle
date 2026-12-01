<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:12:42 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Service;

use ApiPlatform\Metadata\HttpOperation;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\MethodRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Http\AccessMap;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * Decides whether the current caller may use ONE API Platform operation,
 * independent of any OpenAPI document (operations with `openapi: false`
 * are decided like any other).
 *
 * An operation is granted only if both of these allow it:
 *
 * 1. its `security` expression, evaluated by {@see OperationSecurityEvaluator}:
 *    - no expression: no restriction;
 *    - expression that references `object` or `previous_object`: it cannot
 *      be decided without an object, so `$showObjectDependentOperations`
 *      decides (an explicit rule, not an evaluation error). This needs an
 *      access checker that can detect object dependency (API Platform's
 *      Symfony ResourceAccessChecker can); with any other access checker
 *      every expression is evaluated with `object` = null, so an
 *      object-dependent one usually fails and is denied;
 *    - any other expression: evaluated with `object` = null. Fails closed:
 *      an evaluation error, an unparsable expression (e.g. one using the
 *      `request` variable), a missing symfony/expression-language or a
 *      missing security component (no resource access checker) deny it;
 * 2. the firewall's `access_control` rule for the operation's path and
 *    method, decided like Symfony's AccessListener does it: the first rule
 *    of the access map that matches wins, a rule without attributes allows,
 *    otherwise the access decision manager decides the rule's attributes
 *    for the current token (a NullToken for an anonymous caller). Without
 *    access map or access decision manager, `access_control` does not
 *    restrict.
 *
 * The path of an operation ({@see pathOf()}) follows
 * `ApiPlatform\OpenApi\Factory\OpenApiFactory::collectPaths()`: the
 * router's path of the route `routeName ?? name` (contains the route
 * prefix, e.g. `/api`), falling back to `routePrefix + uriTemplate`, with a
 * trailing `{._format}` / `.{_format}` removed.
 *
 * Decision keys (see `Dmstr\ApiPlatformUtils\OpenApi\Filter\GrantSet`):
 * - `security:<resource class>\n<expression>` per distinct evaluated
 *   expression, `security-object:<resource class>\n<expression>` for an
 *   object-dependent one (its value is the configuration switch);
 * - `access_control:rule:<index>` per rule of Symfony's {@see AccessMap},
 *   when both the rule's request matcher and its attributes depend on the
 *   path and method only;
 * - `access_control:request:<METHOD> <path>` per path+method for every
 *   other rule: rules with an `allow_if` expression (or any attribute that
 *   is not a string), with host, IP, port, scheme, route-attribute or
 *   custom request matchers, and every rule of an access map that is not
 *   Symfony's own {@see AccessMap} (its rules cannot be told apart).
 *
 * The access map is matched against a synthetic request: the path with
 * every `{placeholder}` replaced by a UUID-shaped segment, the operation's
 * method, and host, port, scheme and client IP of the real request. Known
 * limits:
 * - matchers on route attributes (`route`, `attributes`) or request
 *   conditions other than path, method, host, port, scheme and IP do not
 *   match the synthetic request the way they match the real one;
 * - a path whose access rule depends on the placeholder's value (a path
 *   regex that only matches a certain id format) is decided for the
 *   UUID-shaped segment;
 * - voters that inspect the request subject see the synthetic request,
 *   and a rule decided once (`access_control:rule:*`) is decided with the
 *   synthetic request of the first path that falls under it.
 *
 * Decisions are memoised only in the {@see OperationAccessMemo} the caller
 * passes in (one per caller and request). The service itself caches only
 * configuration (route collection, access rules), never a decision, so it
 * is safe in long-lived worker processes.
 */
final class OperationAccessDecider
{
    /** Path segment that replaces each `{placeholder}` of a path in the synthetic request. */
    public const string PLACEHOLDER_SEGMENT = '00000000-0000-4000-8000-000000000000';

    public const string KEY_SECURITY = 'security:';
    public const string KEY_SECURITY_OBJECT = 'security-object:';
    public const string KEY_ACCESS_RULE = 'access_control:rule:';
    public const string KEY_ACCESS_REQUEST = 'access_control:request:';

    private ?RouteCollection $routeCollection = null;

    /** @var list<array{0: ?RequestMatcherInterface, 1: array<mixed>}>|false|null false: not introspectable */
    private array|false|null $accessRules = null;

    public function __construct(
        private readonly OperationSecurityEvaluator $securityEvaluator,
        private readonly bool $showObjectDependentOperations = true,
        private readonly ?RouterInterface $router = null,
        private readonly ?AccessMapInterface $accessMap = null,
        private readonly ?AccessDecisionManagerInterface $accessDecisionManager = null,
        private readonly ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    /**
     * Whether the current caller may use the operation: `security`
     * expression and `access_control` both allow it. Fails closed: anything
     * that throws denies, and so does an operation without uri template and
     * route name while `access_control` is active (its path is unknown).
     *
     * The operation's class should be set (API Platform's metadata factory
     * sets it); it is part of the security decision key.
     *
     * @param Request                  $request the real (main) request: host, port, scheme and client IP are used for `access_control`
     * @param OperationAccessMemo|null $memo    decisions of the same caller in the same request; null decides without sharing
     */
    public function isGranted(HttpOperation $operation, Request $request, ?OperationAccessMemo $memo = null): bool
    {
        $memo ??= new OperationAccessMemo();

        try {
            $securityKey = $this->securityKey($operation, $memo);
            if (null !== $securityKey && !$memo->get($securityKey)) {
                return false;
            }

            if (null === $operation->getUriTemplate() && null === $operation->getRouteName()) {
                return !$this->hasAccessControl();
            }

            $accessKey = $this->accessControlKey($this->pathOf($operation), strtoupper($operation->getMethod()), $request, $memo);

            return null === $accessKey || $memo->get($accessKey);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Decides the operation's `security` expression into the memo.
     *
     * @return string|null the decision key in the memo; null when the operation has no expression (no restriction)
     */
    public function securityKey(HttpOperation $operation, OperationAccessMemo $memo): ?string
    {
        if (!$this->securityEvaluator->hasSecurityExpression($operation)) {
            return null;
        }

        $id = $operation->getClass() . "\n" . (string) $operation->getSecurity();

        if ($memo->has($key = self::KEY_SECURITY . $id)) {
            return $key;
        }
        if ($memo->has($objectKey = self::KEY_SECURITY_OBJECT . $id)) {
            return $objectKey;
        }

        // Without an access checker nothing can be evaluated: deny (R9),
        // before the conservative "every expression is object-dependent"
        // assumption could show it.
        if (!$this->securityEvaluator->isAvailable()) {
            $memo->set($key, false);

            return $key;
        }

        // Without an object-variable checker the evaluator assumes every
        // expression object-dependent; showing them all would show every
        // secured operation. The expression is evaluated instead (with
        // `object` = null), and an object-dependent one then fails closed.
        if ($this->securityEvaluator->canDetectObjectDependency() && $this->securityEvaluator->isObjectDependent($operation)) {
            $memo->set($objectKey, $this->showObjectDependentOperations);

            return $objectKey;
        }

        $memo->set($key, $this->securityEvaluator->evaluate($operation)->isGranted());

        return $key;
    }

    /**
     * Decides the `access_control` rule for a path and method into the memo.
     *
     * @param string $path    path as {@see pathOf()} returns it, `{placeholder}`s allowed
     * @param string $method  upper-case HTTP method
     * @param Request $request the real (main) request
     *
     * @return string|null the decision key in the memo; null when `access_control` does not restrict (no access map, no matching rule, rule without attributes)
     */
    public function accessControlKey(string $path, string $method, Request $request, OperationAccessMemo $memo): ?string
    {
        if (!$this->hasAccessControl()) {
            return null;
        }

        $syntheticRequest = $this->syntheticRequest($request, $path, $method);
        [$attributes, $ruleIndex] = $this->matchAccessRule($syntheticRequest);

        if (null === $attributes || [] === $attributes) {
            return null;
        }

        $key = null === $ruleIndex
            ? self::KEY_ACCESS_REQUEST . $method . ' ' . $path
            : self::KEY_ACCESS_RULE . $ruleIndex;

        if (!$memo->has($key)) {
            $memo->set($key, $this->decideAccess($attributes, $syntheticRequest));
        }

        return $key;
    }

    /**
     * The path the operation is served at, as in the OpenAPI document.
     */
    public function pathOf(HttpOperation $operation): string
    {
        $routeName = $operation->getRouteName() ?? $operation->getName();
        $route = null !== $routeName ? $this->routeCollection()?->get($routeName) : null;

        $path = null !== $route
            ? $route->getPath()
            : rtrim($operation->getRoutePrefix() ?? '', '/') . '/' . ltrim($operation->getUriTemplate() ?? '', '/');

        if (str_ends_with($path, '{._format}') || str_ends_with($path, '.{_format}')) {
            $path = substr($path, 0, -10);
        }

        return str_starts_with($path, '/') ? $path : '/' . $path;
    }

    private function hasAccessControl(): bool
    {
        return null !== $this->accessMap && null !== $this->accessDecisionManager;
    }

    /**
     * First matching rule wins, as in {@see AccessMap::getPatterns()}.
     *
     * @return array{0: array<mixed>|null, 1: int|null} attributes, and the rule index when the rule is request-independent
     */
    private function matchAccessRule(Request $syntheticRequest): array
    {
        $rules = $this->accessRules();
        if (false === $rules) {
            [$attributes] = $this->accessMap->getPatterns($syntheticRequest);

            return [$attributes, null];
        }

        foreach ($rules as $index => [$matcher, $attributes]) {
            if (null === $matcher || $matcher->matches($syntheticRequest)) {
                return [$attributes, $this->isRequestIndependent($matcher, $attributes) ? $index : null];
            }
        }

        return [null, null];
    }

    /**
     * Decides the rule's attributes the way Symfony's AccessListener does:
     * all attributes at once (multiple attributes allowed), the request as
     * subject. Any error denies.
     *
     * @param array<mixed> $attributes
     */
    private function decideAccess(array $attributes, Request $syntheticRequest): bool
    {
        // An anonymous caller has no token; AccessListener uses a NullToken.
        $token = $this->tokenStorage?->getToken() ?? new NullToken();

        try {
            if (\count($attributes) > 1) {
                // AccessDecisionManager and its traceable variant take
                // `$allowMultipleAttributes` as boolean fourth argument.
                return $this->accessDecisionManager->decide($token, $attributes, $syntheticRequest, true);
            }

            return $this->accessDecisionManager->decide($token, $attributes, $syntheticRequest);
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * The rules of Symfony's own {@see AccessMap}, read from its private
     * list, so a rule can be identified and its matcher inspected. False
     * for any other access map implementation, or when the list cannot be
     * read: every path+method then gets its own access decision key.
     *
     * Configuration only, the same for every caller.
     *
     * @return list<array{0: ?RequestMatcherInterface, 1: array<mixed>}>|false
     */
    private function accessRules(): array|false
    {
        if (null !== $this->accessRules) {
            return $this->accessRules;
        }

        $this->accessRules = false;
        if (null === $this->accessMap || AccessMap::class !== $this->accessMap::class) {
            return false;
        }

        try {
            $map = (new \ReflectionProperty(AccessMap::class, 'map'))->getValue($this->accessMap);
        } catch (\ReflectionException) {
            return false;
        }
        if (!\is_array($map)) {
            return false;
        }

        $rules = [];
        foreach (array_values($map) as $entry) {
            if (!\is_array($entry)
                || !(null === ($entry[0] ?? null) || $entry[0] instanceof RequestMatcherInterface)
                || !\is_array($entry[1] ?? null)
            ) {
                return false;
            }
            $rules[] = [$entry[0] ?? null, $entry[1]];
        }

        return $this->accessRules = $rules;
    }

    /**
     * A rule is request-independent when its outcome depends on path and
     * method only: plain string attributes (roles, PUBLIC_ACCESS, …) and a
     * matcher made of path and method matchers.
     *
     * @param array<mixed> $attributes
     */
    private function isRequestIndependent(?RequestMatcherInterface $matcher, array $attributes): bool
    {
        foreach ($attributes as $attribute) {
            if (!\is_string($attribute)) {
                return false;
            }
        }

        return null === $matcher || $this->isPathOrMethodMatcher($matcher);
    }

    private function isPathOrMethodMatcher(RequestMatcherInterface $matcher): bool
    {
        if ($matcher instanceof PathRequestMatcher || $matcher instanceof MethodRequestMatcher) {
            return true;
        }

        if (ChainRequestMatcher::class !== $matcher::class) {
            return false;
        }

        try {
            $matchers = (new \ReflectionProperty(ChainRequestMatcher::class, 'matchers'))->getValue($matcher);
        } catch (\ReflectionException) {
            return false;
        }
        // A generator could be consumed by iterating it here.
        if (!\is_array($matchers)) {
            return false;
        }

        foreach ($matchers as $inner) {
            if (!$inner instanceof RequestMatcherInterface || !$this->isPathOrMethodMatcher($inner)) {
                return false;
            }
        }

        return true;
    }

    private function syntheticRequest(Request $request, string $path, string $method): Request
    {
        $uri = preg_replace('/\{[^}\/]*\}/', self::PLACEHOLDER_SEGMENT, $path) ?? $path;

        $server = [
            'HTTP_HOST' => $request->getHttpHost(),
            'SERVER_NAME' => $request->getHost(),
            'SERVER_PORT' => (int) ($request->getPort() ?? ($request->isSecure() ? 443 : 80)),
            'HTTPS' => $request->isSecure() ? 'on' : 'off',
        ];
        $clientIp = $request->getClientIp();
        if (null !== $clientIp) {
            $server['REMOTE_ADDR'] = $clientIp;
        }

        return Request::create($uri, $method, [], [], [], $server);
    }

    /**
     * Configuration only, the same for every caller.
     */
    private function routeCollection(): ?RouteCollection
    {
        if (null === $this->routeCollection && null !== $this->router) {
            $this->routeCollection = $this->router->getRouteCollection();
        }

        return $this->routeCollection;
    }
}
