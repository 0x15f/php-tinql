<?php

declare(strict_types=1);
require dirname(__DIR__) . '/vendor/autoload.php';
set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
function same(mixed $expected, mixed $actual, string $context = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($context . '\nExpected ' . var_export($expected, true) . '\nActual ' . var_export($actual, true));
    }
}
function fails(callable $run, string $class, ?string $kind = null, ?int $offset = null): void
{
    try {
        $run();
    } catch (Throwable $e) {
        if (!$e instanceof $class) {
            throw new RuntimeException('Unexpected ' . $e::class . ': ' . $e->getMessage(), 0, $e);
        }
        if ($kind !== null) {
            same($kind, $e->kind->value);
        }
        if ($offset !== null) {
            same($offset, $e->offset);
        }
        return;
    }
    throw new RuntimeException('Expected ' . $class);
}
