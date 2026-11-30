<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\Inconsistent;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\GetCollection;
use Dmstr\ApiPlatformUtils\Tests\Fixtures\OpenApiGuard\State\VaultProvider;

/**
 * Inconsistent resource: no `security` expression, so the OpenAPI filter
 * lists it for every caller, but its provider denies everyone without
 * ROLE_ADMIN. A logged-in ROLE_USER gets 403 (the guard's violation), an
 * anonymous caller gets 401 from the firewall entry point.
 */
#[ApiResource(
    shortName: 'Vault',
    operations: [
        new GetCollection(provider: VaultProvider::class),
    ],
)]
class Vault
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
