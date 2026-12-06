<?php

declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use TinQL\{Document, TinQL, TokenizerOptions};

$document = Document::analyze('abcdefghij', new TokenizerOptions(stemmer: 'en', maxTokenBytes: 4));
$span = TinQL::parse('efgh')->spans($document)[0];
same([0,10], [$span->startOffset,$span->endOffset]);
$document = Document::analyze('ééééabcdzz', new TokenizerOptions(maxTokenBytes: 4));
$span = TinQL::parse('abcd')->spans($document)[0];
same([4,8,8,12], [$span->startOffset,$span->endOffset,$span->startByte,$span->endByte]);
$document = Document::analyze('a 👨‍👩‍👧‍👦 b', new TokenizerOptions(maxTokenBytes: 4));
$span = TinQL::parse('👨')->spans($document)[0];
same('👨‍👩‍👧‍👦', mb_substr('a 👨‍👩‍👧‍👦 b', $span->startOffset, $span->endOffset - $span->startOffset));
same($document->tokens, Document::fromTokens($document->tokens, $document->positionCount, $document->options)->tokens);

fails(fn () => new \TinQL\Token('word', PHP_INT_MAX, 0, 4, 0, 4), InvalidArgumentException::class);
same(PHP_INT_MAX, \TinQL\Document::fromTokens([new \TinQL\Token('word', PHP_INT_MAX - 1, 0, 4, 0, 4)])->positionCount);
echo "Production offset and shared-source token regressions passed.\n";
