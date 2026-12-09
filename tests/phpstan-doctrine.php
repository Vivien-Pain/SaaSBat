<?php

use App\Kernel;

require dirname(__DIR__).'/tests/bootstrap.php';

$kernel = new Kernel('test', false);
$kernel->boot();

return $kernel->getContainer()->get('doctrine')->getManager();
