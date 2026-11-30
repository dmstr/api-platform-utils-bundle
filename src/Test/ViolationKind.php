<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

/**
 * What went wrong with a documented operation, and the status judgement
 * of the OpenAPI guard.
 */
enum ViolationKind: string
{
    /** 403: the document lists the operation for this caller, but the caller may not execute it */
    case Forbidden = 'forbidden';

    /** 5xx: the guard cannot tell whether the caller may execute the operation, so it fails as well */
    case ServerError = 'server error';

    /** the OpenAPI document itself could not be fetched or decoded for this caller */
    case DocumentUnavailable = 'document unavailable';

    /**
     * Judges the status of an operation call. 403 is a violation, every
     * 5xx is one of its own kind; everything else is fine — notably 401
     * (unauthenticated), 404 (dummy id), 400/405/415/422 (dummy input).
     */
    public static function forStatus(int $status): ?self
    {
        return match (true) {
            403 === $status => self::Forbidden,
            $status >= 500 => self::ServerError,
            default => null,
        };
    }
}
