<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\{Document, EvaluationOptions, TinQL, Token, TokenizerOptions};
use TinQL\Internal\Evaluator;

$coordinates = static fn (array $spans): array => array_map(static fn ($span): array => $span->jsonSerialize(), $spans);
$rules = ['a AND b', 'a OR b', 'a AND NOT b', '*', '* AND a', '[a (b AND a)]', 'ALL OF [a b]', 'AT LEAST 0 OF [a b]', '(a NEAR/3 b) AND MATCHES [0-9]+', 'a', 'missing', '[a b]', '"a b"', '"a a"', '"a b a"', 'a THEN/3 b', 'a NEAR/3 b', 'a THEN/0 a', 'MATCHES [a-z]+', 'MATCHES ^[0-9]+$', 'a THEN/2 MATCHES [a-z]+', 'MATCHES [a-z]+ NEAR/3 b', '(a NEAR/3 b) WITHIN 2', '([a b]) IN FIRST 2 WORDS', '(a THEN/3 b) IN WORDS 2 TO 5', 'a IN LAST 2 WORDS', 'a IN MIDDLE 50%', '("a b")^2', '(a AND b) WITHIN 3', 'MATCHES (a+)+', 'MATCHES [^a]+', 'MATCHES a.*', 'MATCHES \\x00'];
$count = 0;
foreach ($rules as $rule) {
    $query = TinQL::parse($rule);
    $plan = $query->prepare();
    $match = $plan->matcher();
    $restored = unserialize(serialize($plan));
    same($plan, $query->prepare(), 'prepare reuses the analyzer-specific plan');
    for ($mask = 0; $mask < 243; ++$mask) {
        $value = $mask;
        $words = [];
        for ($i = 0; $i < 5; ++$i) {
            $words[] = ['a', 'b', '10'][$value % 3];
            $value = intdiv($value, 3);
        }
        $document = Document::analyze(implode(' ', $words));
        $root = $query->compile($document->options);
        $reference = (new Evaluator($document))->evaluate($root, spanContext: true);
        $expected = (new Evaluator($document))->evaluate($root)->matched;
        same($expected, $query->matches($document), $rule);
        same($expected, $match($document), 'callable '.$rule);
        same($expected, $restored->matches($document), 'restored '.$rule);
        same($coordinates($reference->spans), $coordinates($query->spans($document)), 'span '.$rule.' / '.implode(' ', $words));
        $pattern = $plan->toPcre();
        if ($pattern !== null) {
            same($expected, preg_match($pattern, $document->toPcreSubject()) === 1, 'native '.$rule);
        }
        ++$count;
    }
}
// Header delimiters must not be confused with single-byte token contents.
foreach ([2, 48, 64] as $size) {
    $doc = Document::analyze(str_repeat('1 ', $size));
    foreach (['0', '[0 missing]', '0 IN FIRST 64 WORDS', 'MATCHES \\x{2}', 'MATCHES [0-9]+ THEN/1 0', '0 NEAR/2 1'] as $rule) {
        $q = TinQL::parse($rule);
        $plan = $q->prepare();
        same(false, $plan->matches($doc), 'single-byte header membership');
        same(false, $plan->matcher()($doc), 'single-byte header callable');
        same([], $plan->spans($doc), 'single-byte header spans');
        same(false, preg_match($plan->toPcre(), $doc->toPcreSubject()) === 1, 'single-byte header export');
    }
}
// Position bytes and one-byte payloads must remain separate at every header.
foreach ([range(1, 64), range(64, 1), array_merge(range(33, 64), range(33, 64))] as $bytes) {
    $tokens = [];
    foreach ($bytes as $position => $byte) {
        $tokens[] = new Token(chr($byte), $position, $position, $position + 1, $position, $position + 1);
    }
    $doc = Document::fromTokens($tokens);
    foreach (['MATCHES [\\x{1}-\\x{40}]', 'MATCHES \\x{2}', 'MATCHES \\x{2} IN FIRST 10 WORDS', 'MATCHES \\x{2} NEAR/3 MATCHES \\x{3}'] as $rule) {
        $q = TinQL::parse($rule);
        $prepared = $q->prepare();
        $root = $q->compile();
        $expected = (new Evaluator($doc))->evaluate($root)->matched;
        same($expected, $prepared->matches($doc), 'byte payload membership');
        same($expected, preg_match($prepared->toPcre(), $doc->toPcreSubject()) === 1, 'byte payload export');
        same($coordinates((new Evaluator($doc))->evaluate($root, spanContext: true)->spans), $coordinates($prepared->spans($doc)), 'byte payload spans');
    }
}
foreach ([new TokenizerOptions(), new TokenizerOptions(stemmer: 'en'), new TokenizerOptions(tokenizer: 'whitespace'), new TokenizerOptions(caseFold: false, accentFold: false)] as $options) {
    foreach (['Café cafe CAFÉ running runs 😊', 'a a a b b b', '', '---', 'a 10 b 20', str_repeat('a ', 65)] as $text) {
        foreach (['"a a"', 'a NEAR/4 b', '[cafe running]', 'MATCHES [a-z]+', 'MATCHES [0-9]+'] as $rule) {
            $query = TinQL::parse($rule);
            $doc = Document::analyze($text, $options);
            $prepared = $query->prepare($options);
            $reference = (new Evaluator($doc))->evaluate($query->compile($options), spanContext: true);
            same($coordinates($reference->spans), $coordinates($prepared->spans($doc)));
            same($query->matches($doc), $prepared->matches($text));
            ++$count;
        }
    }
}
foreach ([0, 3] as $gap) {
    $tokens = [new Token('a', $gap, 0, 1, 0, 1), new Token('b', $gap + 2, 2, 3, 2, 3)];
    $doc = Document::fromTokens($tokens);
    same(null, $doc->toPcreSubject());
    foreach (['a', 'a THEN/2 b', '"a b"', '[a b] IN FIRST 2 WORDS'] as $rule) {
        $q = TinQL::parse($rule);
        same($coordinates((new Evaluator($doc))->evaluate($q->compile(), spanContext: true)->spans), $coordinates($q->spans($doc)));
    }
}
$null = Document::fromTokens([new Token("a\0b", 0, 0, 3, 0, 3)]);
same(null, $null->toPcreSubject());
same(true, TinQL::parse('MATCHES a.*')->matches($null));
$custom = Document::analyze('A', new TokenizerOptions(caseFold: false));
fails(fn () => TinQL::parse('a')->prepare()->matches($custom), InvalidArgumentException::class);
fails(fn () => TinQL::parse('a')->prepare()->matcher()($custom), InvalidArgumentException::class);
fails(fn () => TinQL::parse('[a b]')->matches('b', new EvaluationOptions(maxOperations: 1)), \TinQL\Exception\LimitException::class);
fails(fn () => TinQL::parse('a')->spans('a a', new EvaluationOptions(maxSpans: 1)), \TinQL\Exception\LimitException::class);
if (function_exists('proc_open')) {
    foreach (['0', '1'] as $jit) {
        $process = proc_open([PHP_BINARY, '-d', 'pcre.backtrack_limit=128', '-d', 'pcre.jit='.$jit, __DIR__.'/fixtures/prepared-host-limits.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        $output = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        same(0, proc_close($process), 'low-host fallback JIT='.$jit.': '.$error);
        same(['matches' => true, 'spans' => 1, 'callable' => true], json_decode($output, true, flags: JSON_THROW_ON_ERROR));
    }
}
$cache = tempnam(sys_get_temp_dir(), 'tinql-compiled-');
try {
    $prepared = TinQL::parse('a THEN/1 MATCHES [0-9]+')->prepare();
    file_put_contents($cache, '<?php return '.var_export([$prepared->toPcre()], true).';');
    $patterns = require $cache;
    $doc = Document::analyze('a 10');
    same(true, preg_match($patterns[0], $doc->toPcreSubject()) === 1, 'build-time PHP pattern array');
    same(true, unserialize(serialize([$prepared]))[0]->matches($doc), 'build-time prepared rule set');
} finally {
    unlink($cache);
}
$hostDocument = Document::analyze('a b');
$hostProximity = TinQL::parse('a THEN/1 b')->prepare();
$hostPhrase = TinQL::parse('"a b"');
$hostPhrase->prepare();
$previous = ini_get('pcre.backtrack_limit');
$depth = ini_get('pcre.recursion_limit');
try {
    ini_set('pcre.backtrack_limit', '1M');
    ini_set('pcre.recursion_limit', '1K');
    same(true, \TinQL\Internal\Regex::nativeAvailable(), 'native admission reads PHP quantity syntax');
    ini_set('pcre.recursion_limit', '1');
    same(false, \TinQL\Internal\Regex::nativeAvailable(), 'native admission observes changed host settings');
    same(true, $hostProximity->matcher()($hostDocument));
    ini_set('pcre.backtrack_limit', '1');
    same(true, $hostPhrase->matches($hostDocument), 'literal plans fall back when host regex limits change');
} finally {
    ini_set('pcre.backtrack_limit', $previous);
    ini_set('pcre.recursion_limit', $depth);
}
echo "$count prepared/native/reference comparisons preserve spans, limits and tokenizer contracts.\n";
