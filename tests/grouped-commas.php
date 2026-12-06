<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\TinQL;

$fixture = json_decode(file_get_contents(__DIR__.'/fixtures/grouped-commas.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($fixture['cases'] as $case) {
    $query = TinQL::parse($case['query']);
    same($case['expected'], $query->matches($case['document']), $case['query'].' against '.$case['document']);
    same(true, $query->ast()->equals(TinQL::parse($query->toString())->ast()), 'canonical roundtrip: '.$case['query']);
}
$options = new \TinQL\ParserOptions(maxDepth: 1);
$query = TinQL::parse('red,blue', $options);
same(true, $query->ast()->equals(TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR), $options)->ast()), 'depth-one JSON roundtrip');
same(true, TinQL::parse('[(red,blue)]', new \TinQL\ParserOptions(maxNodes: 3))->ast()->equals(TinQL::parse('[red blue]')->ast()), 'count retained AST nodes');
foreach (['OR', 'AND', 'MATCHES', 'OR-blue', 'IN', 'ALL'] as $keyword) {
    $query = TinQL::parse('ALL OF [(red,'.$keyword.',blue)]');
    $native = unserialize(serialize($query));
    $json = TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR));
    same(true, $query->ast()->equals($native->ast()), $keyword.' native AST');
    same(true, $query->ast()->equals($json->ast()), $keyword.' JSON AST');
    same($query->matches('red'), $native->matches('red'), $keyword.' native matching');
}
foreach (['[(,1)]' => '[1]', '[(1,)]' => '[1]', '[(1,,2)]' => '[1 2]', '[(,1,2,)]' => '[1,2]'] as $source => $canonical) {
    same(true, TinQL::parse($source)->ast()->equals(TinQL::parse($canonical)->ast()), $source);
}
same(['1' => 1.0], TinQL::parse('[(,1)]')->weights(new \TinQL\TokenizerOptions(tokenizer: 'whitespace')));
same([',1' => 1.0], \TinQL\TinQuery::anyOf([\TinQL\TinQuery::raw(',1')])->toQuery()->weights(new \TinQL\TokenizerOptions(tokenizer: 'whitespace')));
echo count($fixture['cases'])." production grouped-comma comparisons and roundtrips passed.\n";
