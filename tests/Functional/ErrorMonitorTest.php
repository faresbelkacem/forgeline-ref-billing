<?php

namespace App\Tests\Functional;

use Sentry\State\HubInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class ErrorMonitorTest extends KernelTestCase
{
    /** @var array<string, string|null> */
    private array $saved = [];

    protected function tearDown(): void
    {
        foreach ($this->saved as $name => $value) {
            if (null === $value) {
                unset($_SERVER[$name], $_ENV[$name]);
                putenv($name);
            } else {
                $_SERVER[$name] = $_ENV[$name] = $value;
                putenv("$name=$value");
            }
        }
        parent::tearDown();
    }

    public function testEventsCarryEnvironmentAndReleaseFromTheEnvironment(): void
    {
        // Fake DSN: nothing is ever sent, the test only reads the client options.
        $this->setEnv('SENTRY_DSN', 'https://public@sentry.invalid/1');
        $this->setEnv('SENTRY_ENVIRONMENT', 'production');
        $this->setEnv('SENTRY_RELEASE', '0123456789abcdef0123456789abcdef01234567');

        self::bootKernel();
        $client = self::getContainer()->get(HubInterface::class)->getClient();

        self::assertNotNull($client);
        self::assertSame('production', $client->getOptions()->getEnvironment());
        self::assertSame('0123456789abcdef0123456789abcdef01234567', $client->getOptions()->getRelease());

        // With a DSN the SDK registers its own handlers when the kernel boots; give them back.
        restore_error_handler();
        restore_exception_handler();
    }

    public function testNoDsnMeansNoReporting(): void
    {
        $this->setEnv('SENTRY_DSN', '');
        self::bootKernel();
        $client = self::getContainer()->get(HubInterface::class)->getClient();

        self::assertTrue(null === $client || null === $client->getOptions()->getDsn());
    }

    private function setEnv(string $name, string $value): void
    {
        $this->saved[$name] ??= $_SERVER[$name] ?? null;
        $_SERVER[$name] = $_ENV[$name] = $value;
        putenv("$name=$value");
    }
}
