<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use Dmstr\ApiPlatformUtils\Metadata\CustomAction;

/**
 * Custom actions (`custom_action: true`): a public status GET and an
 * admin-only pull POST (documented on the Entrypoint property).
 */
#[ApiResource(
    operations: [
        new Get(),
        new Get(uriTemplate: '/levers/{id}/status', name: 'lever_status', input: false, output: false, extraProperties: [CustomAction::MARKER => true]),
        new Post(uriTemplate: '/levers/{id}/pull', name: 'lever_pull', input: false, output: false, extraProperties: [CustomAction::MARKER => true], security: "is_granted('ROLE_ADMIN')"),
    ],
)]
class Lever
{
    #[ApiProperty(identifier: true)]
    public string $id = '';
}
