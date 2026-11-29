<?php

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

abstract class DatabaseTestCase extends WebTestCase
{
    /** Fresh database built by the real migrations, then seeded. */
    protected function migrateAndSeed(): void
    {
        $file = dirname(__DIR__, 2).'/var/data_test.db';
        if (is_file($file)) {
            unlink($file);
        }
        $this->runConsoleCommand('doctrine:migrations:migrate', ['--no-interaction' => true]);
        $this->runConsoleCommand('app:seed');
    }

    protected function runConsoleCommand(string $command, array $parameters = []): string
    {
        $app = new Application(self::$kernel);
        $app->setAutoExit(false);
        $out = new BufferedOutput();
        $code = $app->run(new ArrayInput(['command' => $command] + $parameters), $out);
        $text = $out->fetch();
        self::assertSame(0, $code, $text);

        return $text;
    }
}
