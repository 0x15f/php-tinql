<?php

declare(strict_types=1);
require dirname(__DIR__, 2).'/vendor/autoload.php';

use TinQL\TinQuery;

foreach ([1.2345, 0.000001, 0.1, 10000.0, -0.0] as $factor) {
    $query = TinQuery::term('beer')->boost($factor);
    if ($query->toQuery()->weights()['beer'] !== abs($factor) || TinQuery::anyOf([$query])->toQuery()->weights()['beer'] !== abs($factor)) {
        exit(1);
    }
}
echo 'precise';
