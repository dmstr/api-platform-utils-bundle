<?php
// file generated with AI assistance: Claude Code - 2026-11-30 23:30:21 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Fixtures\HydraFilter;

use Dmstr\ApiPlatformUtils\EventListener\HydraDocumentationFilterListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Stands for a consumer that changes `/api/docs.jsonld` after API
 * Platform and the bundle's enrichment, but before the filter. The request
 * header {@see self::HEADER} selects what it does:
 *
 * - `add-class`: appends a class `Intruder` with one GET and an Entrypoint
 *   property `#Entrypoint/intruder` with one GET;
 * - `add-operation`: appends a GET to the class-level list of `Ticket`;
 * - `reorder`: reverses the class-level list of `Ticket` (GET, DELETE);
 * - `method-mismatch`: sets the first class-level entry of `Ticket` to PATCH;
 * - `non-json`: replaces the body by text that is no JSON;
 * - `non-object`: replaces the body by a JSON list.
 */
final class TamperingDocumentationListener implements EventSubscriberInterface
{
    public const string HEADER = 'X-Hydra-Tamper';

    public static function getSubscribedEvents(): array
    {
        // between the enrichment (-32) and the filter
        return [KernelEvents::RESPONSE => ['tamper', HydraDocumentationFilterListener::PRIORITY + 4]];
    }

    public function tamper(ResponseEvent $event): void
    {
        $mode = $event->getRequest()->headers->get(self::HEADER);
        if (null === $mode || 'api_doc' !== $event->getRequest()->attributes->get('_route')) {
            return;
        }
        $response = $event->getResponse();

        if ('non-json' === $mode) {
            $response->setContent('this is not json');

            return;
        }
        if ('non-object' === $mode) {
            $response->setContent('[1,2,3]');

            return;
        }

        $document = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        foreach ($document['hydra:supportedClass'] as &$class) {
            $title = $class['hydra:title'] ?? null;
            if ('Ticket' === $title) {
                match ($mode) {
                    'add-operation' => $class['hydra:supportedOperation'][] = ['@type' => 'hydra:Operation', 'hydra:method' => 'GET', 'hydra:title' => 'added', '@id' => '/api/tickets/added'],
                    'reorder' => $class['hydra:supportedOperation'] = array_reverse($class['hydra:supportedOperation']),
                    'method-mismatch' => $class['hydra:supportedOperation'][0]['hydra:method'] = 'PATCH',
                    default => null,
                };
            }
            if ('Entrypoint' === $title && 'add-class' === $mode) {
                $class['hydra:supportedProperty'][] = [
                    '@type' => 'hydra:SupportedProperty',
                    'hydra:property' => [
                        '@id' => '#Entrypoint/intruder',
                        '@type' => 'hydra:Link',
                        'hydra:supportedOperation' => [['@type' => 'hydra:Operation', 'hydra:method' => 'GET', '@id' => '/api/intruders']],
                    ],
                ];
            }
        }
        unset($class);

        if ('add-class' === $mode) {
            $document['hydra:supportedClass'][] = [
                '@id' => '#Intruder',
                '@type' => 'hydra:Class',
                'hydra:title' => 'Intruder',
                'hydra:supportedProperty' => [],
                'hydra:supportedOperation' => [['@type' => 'hydra:Operation', 'hydra:method' => 'GET', 'hydra:uriTemplate' => '/api/intruders/{id}']],
            ];
        }

        $response->setContent(json_encode($document, \JSON_THROW_ON_ERROR));
    }
}
