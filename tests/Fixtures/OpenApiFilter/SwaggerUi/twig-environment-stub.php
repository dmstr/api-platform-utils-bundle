<?php
// file generated with AI assistance: Claude Code - 2026-11-30 20:17:44 UTC

declare(strict_types=1);

namespace Twig;

/*
 * Stand-in for twig/twig, which is no dependency of this bundle. API
 * Platform's SwaggerUiProcessor needs a `Twig\Environment` to render
 * Swagger UI; this stand-in lets the kernel tests run the real processor.
 * Loaded by SecurityTestKernel::createTwig() only when twig/twig is not
 * installed. It renders the Swagger UI data as JSON, so a test can see
 * which operation Swagger UI would pre-select.
 */
if (!class_exists(Environment::class, false)) {
    class Environment
    {
        /**
         * @param array<string, mixed> $context
         */
        public function render(string $name, array $context = []): string
        {
            $data = $context['swagger_data'] ?? [];
            $data['specPaths'] = array_keys((array) ($data['spec']['paths'] ?? []));
            unset($data['spec']);

            return '<!-- ' . $name . ' -->' . json_encode($data, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
        }
    }
}
