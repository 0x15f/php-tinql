<?php

declare(strict_types=1);
require dirname(__DIR__, 2).'/vendor/autoload.php';

use TinQL\TinQL;

foreach (['1.2345', '0.000001', '0.1', '10000', '5e-324'] as $raw) {
    $query = TinQL::parse('beer^'.$raw);
    if (!$query->ast()->equals(TinQL::parse($query->toString())->ast())) {
        exit(1);
    }
    if (unserialize(serialize($query))->weights() !== $query->weights()) {
        exit(1);
    }
}
echo 'precise';
