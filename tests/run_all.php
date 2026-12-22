<?php
declare(strict_types=1);

/**
 * Native CLI test runner. Usage: php8.3 tests/run_all.php
 * Exits non-zero on any failure. Schema tests SKIP when no database is configured.
 */
require __DIR__ . '/bootstrap.php';

$classes = [
    'LogoGeneratorTest',
    'SvgSanitizerTest',
    'SecurityAclTest',
    'QuotaTest',
    'RouterTest',
    'SchemaTest',
    'LintTest',
];

$totalAssertions = 0;
$failures = 0;
$skips = 0;

foreach ($classes as $class) {
    require __DIR__ . '/' . $class . '.php';
    try {
        $result = $class::run();
        $totalAssertions += (int)($result['assertions'] ?? 0);
        if (!empty($result['skipped'])) {
            $skips++;
            echo "SKIP {$class}: {$result['skipped']}\n";
        } else {
            $detail = isset($result['detail']) ? " ({$result['detail']})" : '';
            echo "PASS {$class} [{$result['assertions']} assertions]{$detail}\n";
        }
    } catch (\Throwable $e) {
        $failures++;
        echo "FAIL {$class}: {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
    }
}

echo str_repeat('-', 60) . "\n";
echo "Summary: {$totalAssertions} assertions, {$failures} failed test(s), {$skips} skipped test(s).\n";
exit($failures > 0 ? 1 : 0);
