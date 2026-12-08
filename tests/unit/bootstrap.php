<?php
// PHPUnit bootstrap: Composer autoload (packages and Zavyn\Tests) plus the few WordPress functions the code under
// test calls. Each stub is defined only when WordPress itself is not loaded.
declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require __DIR__ . '/wp-stubs.php';
