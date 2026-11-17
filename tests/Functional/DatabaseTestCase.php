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
        $app = new Application(self::$kernel);
        $app->setAutoExit(false);
        foreach ([['doctrine:migrations:migrate', '--no-interaction' => true], ['app:seed']] as $args) {
            $out = new BufferedOutput();
            $code = $app->run(new ArrayInput(['command' => array_shift($args)] + $args), $out);
            self::assertSame(0, $code, $out->fetch());
        }
    }
}
