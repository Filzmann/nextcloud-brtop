<?php

declare(strict_types=1);

namespace OCA\BrTop\Tests;

use function OCA\LocalBase\Tests\Support\assertContainsString as supportAssertContainsString;
use function OCA\LocalBase\Tests\Support\assertSameValue as supportAssertSameValue;
use function OCA\LocalBase\Tests\Support\assertThrows as supportAssertThrows;

function assertSameValue(mixed $expected, mixed $actual, string $message): void {
    supportAssertSameValue($expected, $actual, $message);
}

function assertContainsString(string $needle, string $haystack, string $message): void {
    supportAssertContainsString($needle, $haystack, $message);
}

function assertThrows(callable $callback, string $exceptionClass, string $message): \Throwable {
    return supportAssertThrows($callback, $exceptionClass, $message);
}

/**
 * Vollstaendiger Template-Quelltext der App in Render-Reihenfolge
 * (index.php mit per require eingebundenen Partials).
 */
function brtop_template_source(string $appRoot): string
{
    $dir = $appRoot . '/templates';
    $src = (string)file_get_contents($dir . '/index.php');
    return (string)preg_replace_callback(
        "/require __DIR__ \. '(\/partials\/[^']+\.php)';/",
        static function (array $m) use ($dir): string {
            return (string)file_get_contents($dir . $m[1]);
        },
        $src
    );
}
