<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\{TinQL, TinQuery, TinQueryCompiler, TinQueryMode, Document, ParserOptions};
use TinQL\Ast\Kind;
use TinQL\Exception\{ParseException, LimitException};

foreach (['', ' ', "\t\r\n", "\u{2003}\u{00a0}"] as $source) {
    $query = TinQL::parse($source);
    same(Kind::Alternatives, $query->ast()->kind);
    same([], $query->ast()->children);
    same('', $query->toString());
    foreach (['word', '', 'red blue', '漢'] as $document) {
        same(false, $query->matches($document));
        same([], $query->spans($document));
        same([], $query->weights(Document::analyze($document)));
    }
    same([], $query->weights());
    same(true, $query->ast()->equals(TinQL::parse($query->toString())->ast()));
    same(true, $query->ast()->equals(TinQL::fromJson(json_encode($query, JSON_THROW_ON_ERROR))->ast()));
    same(true, $query->ast()->equals(unserialize(serialize($query))->ast()));
    fails(fn () => TinQuery::raw($source), InvalidArgumentException::class);
}
foreach (['[]', '""', '()', '( )', 'a OR', 'a AND ()'] as $invalid) {
    fails(fn () => TinQL::parse($invalid), ParseException::class);
}
$compiler = new TinQueryCompiler();
same('*', $compiler->compileString(''));
same('*', $compiler->compileString('', TinQueryMode::Phrase));
same('', $compiler->compileString('', TinQueryMode::Raw));
same(false, TinQL::parse($compiler->compileString('', TinQueryMode::Raw))->matches('word'));
fails(fn () => TinQL::parse('  ', new ParserOptions(maxQueryBytes: 1)), LimitException::class);
echo "Empty-query no-match behavior preserves production semantics and cache roundtrips.\n";
