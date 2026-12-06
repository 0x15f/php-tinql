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
