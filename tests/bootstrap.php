<?php
declare(strict_types=1);

/** Test bootstrap: loads the application without requiring an installed DB. */
define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/app/bootstrap.php';

function test_assert(bool $condition, string $message, int &$assertions): void
{
    $assertions++;
    if (!$condition) {
        throw new \Exception('Assertion failed: ' . $message);
    }
}
