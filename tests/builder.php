<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\{TinQuery as Q, TinQueryCompiler, TinQueryMode, TinQL};
use TinQL\Exception\ParseException;

$base = Q::term('craft');
$expression = $base->then(0, Q::term('beer'))->andNot(Q::term('wine'))->inFirstWords(20);
same('craft', $base->toTin(), 'immutable operand');
same(true, $expression->toQuery()->matches('craft beer'));
same(false, $expression->toQuery()->matches('craft wine'));
same(true, Q::term('a')->or(Q::term('b')->and('c'))->toQuery()->matches('a'));
same(false, Q::term('a')->or('b')->and('c')->toQuery()->matches('a'));

foreach (['a OR b', 'AND', 'AND-word', '*', 'foo?', 'a,b', '"', '\\', '_', '[x]', 'a] OR *', 'café', 'a\"b', 'x^2'] as $literal) {
    $query = Q::term($literal)->toQuery();
    same(true, in_array($query->ast()->kind, [\TinQL\Ast\Kind::Term, \TinQL\Ast\Kind::Phrase], true), $literal);
    same(true, $query->ast()->equals(TinQL::parse((string) $query)->ast()), $literal);
    same(false, $query->matches('unrelated document'), $literal);
}
same(true, Q::phrase('craft beer')->toQuery()->matches('craft beer'));
same(false, Q::phrase('craft beer')->toQuery()->matches('craft local beer'));
same(true, Q::wildcard('brew*')->toQuery()->matches('brewery'));
same(true, Q::matches('hop.*s')->toQuery()->matches('hops'));
same(true, Q::fuzzy('beer', 1, 0)->toQuery()->matches('deer'));
same(true, Q::all()->toQuery()->matches('anything'));
same(false, Q::all()->toQuery()->matches(''));
same(true, Q::anyOf([Q::raw('a AND b'), Q::term('c')])->toQuery()->matches('c'));
same(false, Q::anyOf([Q::raw('a AND b'), Q::term('c')])->toQuery()->matches('a'));
same(true, Q::atLeast(2, ['a', 'b', 'c'])->toQuery()->matches('a c'));
same(false, Q::atLeastPercent(100, ['a', 'b'])->toQuery()->matches('a'));
same(true, Q::allOf(['a', 'b'])->toQuery()->matches('a b'));
same(['beer' => 0.0], Q::term('beer')->boost(0)->toQuery()->weights());
same(['beer' => 0.000001], Q::term('beer')->boost(0.000001)->toQuery()->weights());

foreach (['encloses', 'notEncloses', 'enclosedBy', 'notEnclosedBy', 'overlapping', 'notOverlapping', 'before', 'after', 'and', 'or', 'andNot'] as $method) {
    $built = Q::phrase('a b')->$method(Q::term('b'));
    same(true, $built->toQuery()->ast()->equals(TinQL::parse($built->toTin())->ast()), $method);
}
foreach (['inFirstWords', 'inFirstPercent', 'inLastWords', 'inLastPercent', 'inMiddlePercent', 'within'] as $method) {
    $built = Q::term('a')->$method(1);
    same(true, $built->toQuery()->ast()->equals(TinQL::parse($built->toTin())->ast()), $method);
}
same(true, Q::term('b')->inWords(2, 2)->toQuery()->matches('a b'));
same(true, Q::term('a')->near(2, 'b')->toQuery()->matches('b x a'));

foreach (['red,blue', Q::raw('red,blue'), Q::raw('red,blue OR green')] as $operand) {
    foreach ([Q::anyOf([$operand, 'yellow']), Q::atLeast(1, [$operand]), Q::atLeastPercent(100, [$operand]), Q::allOf([$operand])] as $list) {
        same(true, $list->toQuery()->matches('red blue'));
        same(false, $list->toQuery()->matches('red'));
    }
}
same(true, Q::anyOf(['"[1,000 2,000] units"', 'bulk'])->toQuery()->matches('1,000 units'));
same(false, Q::anyOf(['"[1,000 2,000] units"', 'bulk'])->toQuery()->matches('3,000 units'));
same(true, Q::anyOf([Q::raw('[red,blue]')])->toQuery()->matches('red'));
same(['beer' => 0.0], Q::term('beer')->boost(-0.0)->toQuery()->weights());
fails(fn () => Q::anyOf([Q::raw('red,blue~1')]), InvalidArgumentException::class);

$compiler = new TinQueryCompiler();
same(TinQueryMode::Terms, $compiler->defaultMode());
same('beer wine', $compiler->compileString(" beer\u{2003}wine "));
same('"craft beer"', $compiler->compileString('craft beer', 'phrase'));
same('beer OR wine', $compiler->compileString('beer OR wine', TinQueryMode::Raw));
same('*', $compiler->compileString('   '));
same('*', $compiler->compileString("\u{2003}", 'phrase'));
same('*', $compiler->compileString("\u{2003}", 'terms'));
fails(fn () => $compiler->compileString(str_repeat('a', 65537)), \TinQL\Exception\LimitException::class);
fails(fn () => Q::anyOf((static function () {
    while (true) {
        yield 'a';
    }
})()), \TinQL\Exception\LimitException::class);
same('"OR" "*"', $compiler->compileString('OR *'));
same('"craft beer"', (new TinQueryCompiler(TinQueryMode::Phrase))->compileString('craft beer'));
fails(fn () => $compiler->compileString('x', 'unknown'), InvalidArgumentException::class);
fails(fn () => $compiler->compileString("\xff"), InvalidArgumentException::class);
fails(fn () => $compiler->compileString('a OR', 'raw'), ParseException::class);
foreach ([fn () => Q::term(''), fn () => Q::phrase(''), fn () => Q::anyOf([]), fn () => Q::term('a')->boost(NAN), fn () => Q::term('a')->boost(INF), fn () => Q::term('a')->boost(-1), fn () => Q::term('a')->boost(10001), fn () => Q::wildcard('a OR b'), fn () => Q::fuzzy('a OR b'), fn () => Q::fuzzy('a', -1)] as $invalid) {
    fails($invalid, InvalidArgumentException::class);
}
fails(fn () => Q::term('a')->within(-1), ParseException::class);
fails(fn () => Q::atLeast(4294967296, ['a']), ParseException::class);
fails(fn () => Q::raw(str_repeat('a', 65537)), \TinQL\Exception\LimitException::class);
foreach (['phrase', 'term', 'regex', 'fuzzy', 'binary', 'list', 'compiler'] as $factory) {
    $process = proc_open([PHP_BINARY, '-d', 'memory_limit=32M', __DIR__.'/fixtures/builder-limits.php', $factory], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start bounded builder probe.');
    }
    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    same(0, proc_close($process), $factory.': '.$errors);
    same('bounded', $output, $factory);
}
$process = proc_open([PHP_BINARY, '-d', 'serialize_precision=2', __DIR__.'/fixtures/builder-precision.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
if (!is_resource($process)) {
    throw new RuntimeException('Unable to start precision probe.');
}
$output = stream_get_contents($pipes[1]);
$errors = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
same(0, proc_close($process), $errors);
same('precise', $output);
echo "Fluent builder composition, literal safety, execution, and text compilation passed.\n";

// The standalone parser is the construction oracle, including original-source
// byte offsets (not just structural equality or runtime Boolean results).
$offsets = static function (\TinQL\Ast\Node $node) use (&$offsets): array {
    return [$node->kind->value, $node->offset(), array_map($offsets, $node->children)];
};
$checkBuilder = static function (Q $builder) use ($offsets): void {
    $query = $builder->toQuery();
    $parsed = TinQL::parse($builder->toTin());
    same(true, $parsed->ast()->equals($query->ast()), $builder->toTin());
    same($offsets($parsed->ast()), $offsets($query->ast()), $builder->toTin().' offsets');
    same($query, $builder->toQuery(), 'cached executable');
    foreach (['red dress size 10', '漢字 blue red', 'red red dress', 'unrelated'] as $text) {
        same($parsed->matches($text), $query->matches($text));
        same(json_encode($parsed->spans($text)), json_encode($query->spans($text)));
    }
};
foreach ([Q::term('red'), Q::phrase('漢字 dress'), Q::wildcard('red*'), Q::matches('[0-9]+'), Q::fuzzy('dress'), Q::anyOf(['red', 'blue']), Q::atLeast(1, ['red', 'blue']), Q::raw('((red OR blue))'), Q::raw('red,blue')] as $leaf) {
    foreach (['and', 'or', 'andNot', 'encloses', 'notEncloses', 'enclosedBy', 'notEnclosedBy', 'overlapping', 'notOverlapping', 'before', 'after'] as $operation) {
        $checkBuilder($leaf->$operation(Q::term('dress')));
    }
    $checkBuilder($leaf->then(2, Q::matches('[0-9]+'))->near(3, 'dress')->inFirstWords(6)->boost(0.25));
}
$shared = Q::phrase('漢字 dress');
$checkBuilder($shared->and($shared)->or($shared));
$checkBuilder(Q::term('red')->and('blue) OR (dress'));

$captureBuilderError = static function (callable $operation): array {
    try {
        $result = $operation();
        return ['ok', $result instanceof Q ? $result->toQuery()->ast()->jsonSerialize() : $result->ast()->jsonSerialize()];
    } catch (\TinQL\Exception\ParseException $error) {
        return [$error::class, $error->kind->value, $error->offset, $error->detail];
    } catch (\TinQL\Exception\LimitException $error) {
        return [$error::class, $error->getMessage()];
    }
};
foreach (['', ' ', 'OR', 'blue OR', '(blue', 'blue]', 'MATCHES [', "\xff", 'a TO ?', 'blue) OR (dress'] as $raw) {
    $source = '(red) AND ('.$raw.')';
    $built = $captureBuilderError(static fn () => Q::term('red')->and($raw));
    $parsed = $captureBuilderError(static fn () => TinQL::parse($source));
    same(json_encode($parsed), json_encode($built), 'raw construction '.$source);
}
foreach ([
    [static fn () => Q::all()->within(2), '(*) WITHIN 2'],
    [static fn () => Q::all()->near(2, 'red'), '(*) NEAR/2 (red)'],
    [static fn () => Q::term('red')->within(-1), '(red) WITHIN -1'],
    [static fn () => Q::term('red')->inWords(1, 4294967296), '(red) IN WORDS 1 TO 4294967296'],
    [static fn () => Q::term('red')->then(-1, 'blue OR'), '(red) THEN/-1 (blue OR)'],
] as [$operation, $source]) {
    same($captureBuilderError(static fn () => TinQL::parse($source)), $captureBuilderError($operation), $source);
}

// A standalone regex can consume its enclosing delimiter when grouped by the builder.
foreach (['\\(?<3', '\\(?P<3', '[0-9]+', '(?:red|gift)', '\\(', '[()]', '(?<name>red)'] as $pattern) {
    $leaf = Q::matches($pattern);
    foreach ([
        [static fn () => $leaf->or(Q::term('gift')), '('.$leaf->toTin().') OR (gift)'],
        [static fn () => Q::term('gift')->and($leaf), '(gift) AND ('.$leaf->toTin().')'],
        [static fn () => $leaf->boost(2), '('.$leaf->toTin().')^2'],
        [static fn () => $leaf->inFirstWords(2), '('.$leaf->toTin().') IN FIRST 2 WORDS'],
    ] as [$operation, $source]) {
        same(json_encode($captureBuilderError(static fn () => TinQL::parse($source))), json_encode($captureBuilderError($operation)), 'regex grouping '.$source);
    }
}

$chain = Q::term('red');
for ($i = 1; $i < 63; ++$i) {
    $chain = $chain->and('dress');
}
$checkBuilder($chain);
fails(fn () => $chain->and('dress'), \TinQL\Exception\LimitException::class);
$right = Q::term('red');
for ($i = 0; $i < 31; ++$i) {
    $right = Q::term('dress')->and($right);
}
$checkBuilder($right);
fails(fn () => Q::term('dress')->and($right), \TinQL\Exception\LimitException::class);
$bigList = Q::anyOf(array_fill(0, 4094, 'red'))->boost(1);
$checkBuilder($bigList);
fails(fn () => $bigList->boost(1), \TinQL\Exception\LimitException::class);
// Minimum parsing creates a transient alternatives node as well as its root.
$minimum = Q::allOf(array_fill(0, 4093, 'red'))->boost(1);
$checkBuilder($minimum);
fails(fn () => $minimum->boost(1), \TinQL\Exception\LimitException::class);
$long = Q::term(str_repeat('a', 65000));
for ($i = 0; $i < 53; ++$i) {
    $long = $long->and('b');
}
same(65530, strlen($long->toTin()));
fails(fn () => $long->and('b'), \TinQL\Exception\LimitException::class);
// Compilation errors retain their byte offsets after deferred materialization.
$badFuzzy = Q::term('漢字')->and(Q::fuzzy('lengthy', 1));
$doc = \TinQL\Document::analyze('lengthy', new \TinQL\TokenizerOptions(maxTokenBytes: 4));
same($captureBuilderError(static fn () => TinQL::parse($badFuzzy->toTin())->matches($doc)), $captureBuilderError(static fn () => $badFuzzy->toQuery()->matches($doc)));
echo "AST-backed immutable construction preserves parser bounds, raw contexts and source offsets.\n";

// Captured from v1.2.0: both the old private Query payload and mangled expression key.
$legacyBuilder = unserialize(base64_decode('TzoxNDoiVGluUUxcVGluUXVlcnkiOjI6e3M6MjE6IgBUaW5RTFxUaW5RdWVyeQBxdWVyeSI7TzoxMToiVGluUUxcUXVlcnkiOjI6e3M6NToicXVlcnkiO3M6NzoiYSBBTkQgYiI7czo3OiJvcHRpb25zIjthOjQ6e3M6MTY6ImltcGxpY2l0T3BlcmF0b3IiO3M6MzoiQU5EIjtzOjEzOiJtYXhRdWVyeUJ5dGVzIjtpOjY1NTM2O3M6ODoibWF4RGVwdGgiO2k6NjQ7czo4OiJtYXhOb2RlcyI7aTo0MDk2O319czoyNjoiAFRpblFMXFRpblF1ZXJ5AGV4cHJlc3Npb24iO3M6MTE6IihhKSBBTkQgKGIpIjt9'));
same('(a) AND (b)', $legacyBuilder->toTin());
$checkBuilder($legacyBuilder->and('c')->boost(2));
foreach ([Q::term('red'), Q::term('red')->and('dress'), $shared->or($shared)] as $builder) {
    $restored = unserialize(serialize($builder));
    same($builder->toTin(), $restored->toTin());
    same(json_encode($builder->toQuery()->ast()), json_encode($restored->toQuery()->ast()));
    $checkBuilder($restored->and('gift'));
    $restoredAgain = unserialize(serialize($restored));
    $checkBuilder($restoredAgain->boost(2));
    same(['expression' => $builder->toTin()], $builder->__serialize());
}
echo "Native builder caches preserve legacy expressions and rebuild validated immutable state.\n";
