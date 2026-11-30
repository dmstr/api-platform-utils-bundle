<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:06:06 UTC

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Test;

use Symfony\Component\BrowserKit\AbstractBrowser;

/**
 * HTTP part of the OpenAPI guard: checks the promise "what the OpenAPI
 * document lists for a caller, that caller may execute".
 *
 * For every caller it fetches the OpenAPI document as that caller and then
 * calls every documented operation that {@see OperationSelection} selects,
 * as the same caller, with path placeholders filled by
 * {@see PathPlaceholderFiller}. Each status is judged by
 * {@see ViolationKind::forStatus()}: 403 and 5xx are violations.
 *
 * The document request: a 401 or 403 means the caller may not read the
 * document, so nothing is documented for it; the caller is recorded as
 * skipped, not as a violation. Any other non-200 status, or a body that is
 * not an OpenAPI JSON document, is a {@see ViolationKind::DocumentUnavailable}
 * violation, so a wrong document URL cannot make the guard pass vacuously.
 *
 * WARNING: the calls are real requests against the application. With the
 * default selection only GET is sent. Writing methods are sent only when
 * opted in via {@see OperationSelection}, and then they execute with all
 * side effects (database writes, messages, mails, external calls) in the
 * environment the browser's kernel runs in.
 *
 * Works with any BrowserKit browser; with Symfony's KernelBrowser the
 * requests go through the kernel in-process. Redirects are not followed
 * (`followRedirects(false)` is set on the browser), so a 3xx is judged as
 * it is. Cookies and history are cleared before each caller.
 */
final class OpenApiGuard
{
    public const string DEFAULT_DOCUMENT_URI = '/api/docs.jsonopenapi';
    public const string DEFAULT_REQUEST_BODY = '{}';

    /** @var \Closure(DocumentedOperation, string): string */
    private readonly \Closure $requestBody;

    /**
     * @param ?\Closure(DocumentedOperation $operation, string $caller): string $requestBody body of writing
     *        requests; default {@see self::DEFAULT_REQUEST_BODY}. Sent with the first documented request
     *        media type as Content-Type (`application/json` if none is documented).
     */
    public function __construct(
        private readonly string $documentUri = self::DEFAULT_DOCUMENT_URI,
        private readonly OperationSelection $selection = new OperationSelection(),
        private readonly PathPlaceholderFiller $placeholderFiller = new PathPlaceholderFiller(),
        ?\Closure $requestBody = null,
        private readonly OpenApiOperationCollector $collector = new OpenApiOperationCollector(),
    ) {
        $this->requestBody = $requestBody ?? static fn (): string => self::DEFAULT_REQUEST_BODY;
    }

    /**
     * @param array<string, array<string, string>>                      $callers         caller name => server parameters sent with
     *                                                                                   every request of that caller, e.g.
     *                                                                                   `['HTTP_AUTHORIZATION' => 'Bearer …']` or
     *                                                                                   `['PHP_AUTH_USER' => …, 'PHP_AUTH_PW' => …]`;
     *                                                                                   `[]` = anonymous
     * @param ?\Closure(AbstractBrowser $client, string $caller): void $configureClient called before each caller's first
     *                                                                                   request, e.g. for `loginUser()`
     */
    public function run(AbstractBrowser $client, array $callers, ?\Closure $configureClient = null): GuardReport
    {
        $report = new GuardReport();
        $client->followRedirects(false);

        foreach ($callers as $caller => $server) {
            $caller = (string) $caller;
            $client->getCookieJar()->clear();
            $client->getHistory()->clear();
            if (null !== $configureClient) {
                $configureClient($client, $caller);
            }

            $operations = $this->fetchOperations($client, $caller, $server, $report);
            foreach ($operations as $operation) {
                if (!$this->selection->selects($operation)) {
                    continue;
                }
                $this->call($client, $caller, $server, $operation, $report);
            }
        }

        return $report;
    }

    /**
     * @param array<string, string> $server
     *
     * @return list<DocumentedOperation>
     */
    private function fetchOperations(AbstractBrowser $client, string $caller, array $server, GuardReport $report): array
    {
        $client->request('GET', $this->documentUri, [], [], $server + ['HTTP_ACCEPT' => 'application/vnd.openapi+json']);
        $response = $client->getInternalResponse();
        $status = $response->getStatusCode();

        if (401 === $status || 403 === $status) {
            $report->skipCaller($caller, $status);

            return [];
        }

        $documentCall = new GuardCall($caller, 'GET', $this->documentUri, $this->documentUri, $status);
        if (200 !== $status) {
            $report->addViolation(new GuardViolation(ViolationKind::DocumentUnavailable, $documentCall, self::detail($response->getContent())));

            return [];
        }

        try {
            $document = json_decode($response->getContent(), true, 512, \JSON_THROW_ON_ERROR);

            return $this->collector->collect(\is_array($document) ? $document : []);
        } catch (\JsonException|\InvalidArgumentException $e) {
            $report->addViolation(new GuardViolation(ViolationKind::DocumentUnavailable, $documentCall, $e->getMessage()));

            return [];
        }
    }

    /**
     * @param array<string, string> $server
     */
    private function call(AbstractBrowser $client, string $caller, array $server, DocumentedOperation $operation, GuardReport $report): void
    {
        $uri = $this->placeholderFiller->fill($operation->path);
        $content = null;
        if (\in_array($operation->method, OperationSelection::WRITING_METHODS, true)) {
            $content = ($this->requestBody)($operation, $caller);
            $server += ['CONTENT_TYPE' => $operation->requestContentTypes[0] ?? 'application/json'];
        }

        $client->request($operation->method, $uri, [], [], $server, $content);
        $response = $client->getInternalResponse();

        $call = new GuardCall($caller, $operation->method, $operation->path, $uri, $response->getStatusCode());
        $report->addCall($call);

        $kind = ViolationKind::forStatus($call->status);
        if (null !== $kind) {
            $report->addViolation(new GuardViolation($kind, $call, self::detail($response->getContent())));
        }
    }

    /**
     * Short error text from a JSON problem / Hydra error body, empty otherwise.
     */
    private static function detail(string $content): string
    {
        try {
            $body = json_decode($content, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return '';
        }
        if (!\is_array($body)) {
            return '';
        }
        foreach (['detail', 'hydra:description', 'description', 'message', 'title'] as $key) {
            if (isset($body[$key]) && \is_string($body[$key]) && '' !== $body[$key]) {
                $text = preg_replace('/\s+/', ' ', $body[$key]) ?? '';

                return mb_strlen($text) > 200 ? mb_substr($text, 0, 199) . '…' : $text;
            }
        }

        return '';
    }
}
