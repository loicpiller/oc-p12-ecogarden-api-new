<?php

// Gives phpstan-doctrine the entity metadata, see https://github.com/phpstan/phpstan-doctrine#configuration

use App\Kernel;
use Symfony\Component\Dotenv\Dotenv;

require __DIR__.'/../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__.'/../.env');

// Same environment as symfony.containerXmlPath in phpstan.dist.neon.
$kernel = new Kernel('dev', true);
$kernel->boot();

return $kernel->getContainer()->get('doctrine')->getManager();
