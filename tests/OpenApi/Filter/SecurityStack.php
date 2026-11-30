<?php
// file generated with AI assistance: Claude Code - 2026-11-30 19:54:27 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\OpenApi\Filter;

use ApiPlatform\Symfony\Security\ResourceAccessChecker;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\Security\Core\Authentication\AuthenticationTrustResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\AuthorizationChecker;
use Symfony\Component\Security\Core\Authorization\ExpressionLanguage;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;
use Symfony\Component\Security\Core\Authorization\Voter\ExpressionVoter;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\AccessMap;

/**
 * The real Symfony security pieces a firewall would use: token storage,
 * access decision manager with role, authenticated and expression voters,
 * authorization checker, API Platform's resource access checker, and an
 * access map built from (path regex => attributes) rules.
 */
final class SecurityStack
{
    public readonly TokenStorage $tokenStorage;
    public readonly AccessDecisionManager $accessDecisionManager;
    public readonly ResourceAccessChecker $resourceAccessChecker;
    public readonly ExpressionLanguage $expressionLanguage;

    public function __construct()
    {
        $trustResolver = new AuthenticationTrustResolver();
        $this->tokenStorage = new TokenStorage();
        $this->expressionLanguage = new ExpressionLanguage();

        $voters = new \ArrayObject([new RoleVoter(), new AuthenticatedVoter($trustResolver)]);
        $this->accessDecisionManager = new AccessDecisionManager($voters);
        $authorizationChecker = new AuthorizationChecker($this->tokenStorage, $this->accessDecisionManager);
        $voters->append(new ExpressionVoter($this->expressionLanguage, $trustResolver, $authorizationChecker));

        $this->resourceAccessChecker = new ResourceAccessChecker(
            $this->expressionLanguage,
            $trustResolver,
            null,
            $this->tokenStorage,
            $authorizationChecker,
        );
    }

    public function anonymous(): self
    {
        $this->tokenStorage->setToken(null);

        return $this;
    }

    /**
     * @param list<string> $roles
     */
    public function login(string $username, array $roles = []): self
    {
        $this->tokenStorage->setToken(new UsernamePasswordToken(new InMemoryUser($username, null, $roles), 'main', $roles));

        return $this;
    }

    /**
     * @param list<array{0: RequestMatcherInterface|string|null, 1: array<mixed>}> $rules matcher (a string is a path regex) => attributes, first match wins
     */
    public static function accessMap(array $rules): AccessMap
    {
        $map = new AccessMap();
        foreach ($rules as [$matcher, $attributes]) {
            if (\is_string($matcher)) {
                $matcher = new ChainRequestMatcher([new PathRequestMatcher($matcher)]);
            }
            $map->add($matcher, $attributes);
        }

        return $map;
    }
}
