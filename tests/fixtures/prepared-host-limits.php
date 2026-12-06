<?php

declare(strict_types=1);
require dirname(__DIR__, 2).'/vendor/autoload.php';

$pattern = '[a';
for ($i = 0; $i < 100; ++$i) {
    $pattern .= '\\x{'.dechex(0x100 + 2 * $i).'}';
}
$query = TinQL\TinQL::parse('MATCHES '.$pattern.']');
$document = TinQL\Document::analyze('a');
echo json_encode(['matches' => $query->matches($document), 'spans' => count($query->spans($document)), 'callable' => $query->prepare()->matcher()($document)], JSON_THROW_ON_ERROR)."\n";
