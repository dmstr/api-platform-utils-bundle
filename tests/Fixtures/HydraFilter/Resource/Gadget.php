<?php
// file generated with AI assistance: Claude Code - 2026-12-01 14:05:24 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter\Resource;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use Dmstr\ApiPlatformUtils\Metadata\CustomAction;

/**
 * Refers to {@see Widget}: a relation (`range`) and two custom actions
 * whose input is a Widget (`hydra:expects`), one on the class (PATCH),
 * one on the Entrypoint property (POST). Visible with `ROLE_REFERENCE`,
 * which only the `hydra_filter_references` environment hands out; removed
 * for every caller in the other environments.
 */
#[ApiResource(
    operations: [
        new Get(security: "is_granted('ROLE_REFERENCE')"),
        new Patch(uriTemplate: '/gadgets/{id}/attach', name: 'gadget_attach', input: Widget::class, extraProperties: [CustomAction::MARKER => true], security: "is_granted('ROLE_REFERENCE')"),
        new Post(uriTemplate: '/gadgets/import', name: 'gadget_import', input: Widget::class, extraProperties: [CustomAction::MARKER => true], security: "is_granted('ROLE_REFERENCE')"),
    ],
)]
class Gadget
{
    #[ApiProperty(identifier: true)]
    public string $id = '';

    public ?Widget $widget = null;
}
