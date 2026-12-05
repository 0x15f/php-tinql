<?php

declare(strict_types=1);
require dirname(__DIR__, 2).'/vendor/autoload.php';

use TinQL\{TinQuery as Q, TinQueryCompiler};
use TinQL\Exception\LimitException;

$input = str_repeat('\\', 12 * 1024 * 1024);
try {
    match ($argv[1]) {
        'phrase' => Q::phrase($input),
        'term' => Q::term($input),
        'regex' => Q::matches($input),
        'fuzzy' => Q::fuzzy($input),
        'binary' => Q::term('a')->and($input),
        'list' => Q::anyOf([$input]),
        'compiler' => (new TinQueryCompiler())->compileString($input),
    };
    exit(1);
} catch (LimitException) {
    echo 'bounded';
}
