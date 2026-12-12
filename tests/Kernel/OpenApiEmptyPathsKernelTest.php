<?php

declare(strict_types=1);

namespace Dmstr\ApiPlatformUtils\Tests\Kernel;

use ApiPlatform\OpenApi\Model\Info;
use ApiPlatform\OpenApi\Model\Paths;
use ApiPlatform\OpenApi\OpenApi;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * An OpenAPI document without paths keeps `paths` an object in the JSON
 * formats wherever it passes API Platform's serializer while the filter is
 * on; with the filter off the output stays as API Platform produces it.
 * Raw strings are asserted, a decoded array cannot tell `[]` from `{}`.
 */
final class OpenApiEmptyPathsKernelTest extends OpenApiFilterKernelTestCase
{
    public function testContainerBuildsWithoutOpenApiSupport(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_SWAGGER_OFF);
        self::assertFalse($client->getContainer()->has('api_platform.openapi.normalizer'));

        $response = self::get($client, '/api', self::ANONYMOUS, ['HTTP_ACCEPT' => 'application/ld+json']);

        self::assertSame(200, $response->getStatusCode(), (string) $response->getContent());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function jsonFormats(): iterable
    {
        yield 'json' => ['json'];
        yield 'jsonopenapi' => ['jsonopenapi'];
    }

    #[DataProvider('jsonFormats')]
    public function testSerializerWritesEmptyPathsAsAnObject(string $format): void
    {
        self::assertStringContainsString('"paths":{}', self::serialize(SecurityTestKernel::ENV_FILTER, $format));
    }

    #[DataProvider('jsonFormats')]
    public function testWithFilterOffTheSerializerOutputStaysAsApiPlatformWritesIt(string $format): void
    {
        self::assertStringContainsString('"paths":[]', self::serialize(SecurityTestKernel::ENV_FILTER_OFF, $format));
    }

    public function testApiWithoutPathsAnswersWithAnEmptyPathsObject(): void
    {
        $client = self::clientFor(SecurityTestKernel::ENV_NO_PATHS);

        $response = self::get($client, '/api/docs.jsonopenapi', self::ANONYMOUS);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('"paths":{}', (string) $response->getContent());
    }

    public function testConsoleExportOfAnApiWithoutPaths(): void
    {
        $kernel = self::bootKernel(['environment' => SecurityTestKernel::ENV_NO_PATHS]);
        $application = new Application($kernel);

        $json = new CommandTester($application->find('api:openapi:export'));
        self::assertSame(0, $json->execute([]));
        self::assertStringContainsString('"paths": {}', $json->getDisplay());

        // API Platform dumps an empty array as a sequence here
        // (DUMP_EMPTY_ARRAY_AS_SEQUENCE) and an \ArrayObject as a map
        // (DUMP_OBJECT_AS_MAP)
        $yaml = new CommandTester($application->find('api:openapi:export'));
        self::assertSame(0, $yaml->execute(['--yaml' => true]));
        self::assertMatchesRegularExpression('/^paths: \{  \}$/m', $yaml->getDisplay());
    }

    private static function serialize(string $environment, string $format): string
    {
        self::ensureKernelShutdown();
        self::bootKernel(['environment' => $environment]);
        $serializer = self::getContainer()->get('api_platform.serializer');
        self::assertInstanceOf(NormalizerInterface::class, $serializer);

        return json_encode($serializer->normalize(new OpenApi(new Info('Test', '1.0.0'), [], new Paths()), $format), \JSON_THROW_ON_ERROR);
    }
}
