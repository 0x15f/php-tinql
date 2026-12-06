<?php

declare(strict_types=1);

return [
    // Plain strings passed to whereTin(): terms, phrase, or raw.
    'default_mode' => 'terms',
    'scout' => [
        'connection' => null,
        'prefix' => 'tinql_',
        'auto_create' => true,
    ],
];
