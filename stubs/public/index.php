<?php

use Nip\Application\Application;
use Nip\Application\Kernel;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

return static function (array $context): Kernel {
    return new Kernel(new Application(dirname(__DIR__)));
};
