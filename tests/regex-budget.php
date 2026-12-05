<?php

declare(strict_types=1);
require __DIR__.'/bootstrap.php';

use TinQL\Document;
use TinQL\EvaluationOptions;
use TinQL\Exception\LimitException;
use TinQL\TinQL;
use TinQL\Token;
use TinQL\TokenizerOptions;

foreach (['MATCHES [a-z]+', 'MATCHES \\p{L}+', 'a*', '(a*) WITHIN 1'] as $source) {
    $query = TinQL::parse($source);
    foreach (['matches', 'spans', 'weights'] as $operation) {
        fails(fn () => $query->$operation(Document::analyze('abc'), new EvaluationOptions(maxOperations: 4)), LimitException::class);
    }
}

// Wildcards compile directly to generated PCRE; an oversized native program
// must still be a LimitException under an application error handler.
$oversized = TinQL::parse('a'.str_repeat('?a', 25000));
foreach (['matches', 'spans', 'weights'] as $operation) {
    fails(fn () => $oversized->$operation(Document::analyze('abc')), LimitException::class);
}

// Ordinary dictionary-wide scans must remain practical with the default budget.
$words = [];
$unicode = [];
for ($i = 0; $i < 1500; ++$i) {
    $words[] = 'item'.$i;
    $value = $i;
    $suffix = '';
    do {
        $suffix = chr(97 + $value % 26).$suffix;
        $value = intdiv($value, 26);
    } while ($value > 0);
    $unicode[] = 'café'.$suffix;
}
foreach ([['MATCHES [a-z0-9]+', Document::analyze(implode(' ', $words))], ['item*', Document::analyze(implode(' ', $words))], ['MATCHES (?i)\\p{L}+', Document::analyze(implode(' ', $unicode), new TokenizerOptions(accentFold: false))]] as [$source, $document]) {
    $query = TinQL::parse($source);
    same(true, $query->matches($document), $source);
    same(1500, count($query->spans($document)), $source);
    same(1500, count($query->weights($document)), $source);
}

// A costly single candidate can use paid retries up to the existing ceiling.
// An ample aggregate budget preserves its native result instead of imposing a
// permanently smaller per-call limit that no EvaluationOptions can relax.
$costly = TinQL::parse('MATCHES (a|aa)+');
$subject = str_repeat('a', 18).'b';
same(false, $costly->matches($subject));
same([], $costly->spans($subject));
same([], $costly->weights(Document::analyze($subject)));
fails(fn () => $costly->matches($subject, new EvaluationOptions(maxOperations: 512)), LimitException::class);

// The same shared allowance applies to repeated clauses, even when every match
// is false and Boolean evaluation must visit the entire dictionary each time.
$document = Document::analyze(implode(' ', array_map(static fn (int $i): string => str_repeat('a', 18).'b'.$i, range(0, 499))));
$query = TinQL::parse(implode(' OR ', array_fill(0, 32, 'MATCHES (a|aa)+')));
foreach (['matches', 'spans', 'weights'] as $operation) {
    fails(fn () => $query->$operation($document), LimitException::class);
}

$cheap = TinQL::parse(implode(' OR ', array_fill(0, 32, 'MATCHES z+')));
foreach (['matches', 'spans', 'weights'] as $operation) {
    fails(fn () => $cheap->$operation($document), LimitException::class);
}

// fromTokens can legitimately supply a single enormous grapheme. Charge its
// bytes before passing it into PCRE; neither scalar count nor bounded arithmetic
// should let it bypass a small/default aggregate allowance.
$term = 'a'.str_repeat("\u{0301}", 600000);
$document = Document::fromTokens([new Token($term, 0, 0, 600001, 0, strlen($term))], options: new TokenizerOptions(accentFold: false));
foreach (['matches', 'spans', 'weights'] as $operation) {
    fails(fn () => TinQL::parse('MATCHES .+')->$operation($document), LimitException::class);
}

echo "Aggregate regex/wildcard budgets and practical dictionary scans passed.\n";

// Pin the admission invariant: every emitted PCRE counter is paid up front,
// representation preparation is paid on cache misses, and byte/variant eviction
// cannot turn repeated preparation into free work.
$compiled = \TinQL\Internal\Regex::compile('zy+');
$cost = 2 * strlen($compiled) + 3 + 128;
$budget = new \TinQL\Internal\Budget($cost);
[$prepared] = $budget->regex($compiled, 3);
same(true, str_starts_with($prepared, '#(*LIMIT_MATCH=128)'));
fails(fn () => $budget->charge(), LimitException::class);
$warm = new \TinQL\Internal\Budget($cost);
$warm->regex($compiled, 3);
fails(fn () => $warm->charge(), LimitException::class);
fails(fn () => (new \TinQL\Internal\Budget($cost - 1))->regex($compiled, 3), LimitException::class);
// Even an enormous caller-provided byte count cannot overflow the estimate or
// raise the pre-existing 100000-counter ceiling.
[$prepared] = (new \TinQL\Internal\Budget(PHP_INT_MAX))->regex($compiled, intdiv(PHP_INT_MAX, 2));
same(true, str_starts_with($prepared, '#(*LIMIT_MATCH=100000)'));
fails(fn () => (new \TinQL\Internal\Budget(PHP_INT_MAX))->regex($compiled, PHP_INT_MAX), LimitException::class);
fails(fn () => \TinQL\Internal\Regex::withMatchLimit($compiled, 100001), LimitException::class);
foreach ([array_map(static fn (int $i): string => 'z'.$i, range(0, 128)), array_map(static fn (int $i): string => '\\p{L}\\p{L}z'.$i, range(0, 63))] as $patterns) {
    $compiled = array_map(\TinQL\Internal\Regex::compile(...), $patterns);
    $cost = array_sum(array_map(static fn (string $pattern): int => 2 * strlen($pattern) + 3 + 128, $compiled));
    $budget = new \TinQL\Internal\Budget($cost + 3 + 128);
    foreach ($compiled as $pattern) {
        same(true, str_starts_with($budget->regex($pattern, 3)[0], '#(*LIMIT_MATCH=128)'));
    }
    // Reusing an evicted variant must pay representation preparation again.
    fails(fn () => $budget->regex($compiled[0], 3), LimitException::class);
}

$checks = 0;
foreach (json_decode(file_get_contents(__DIR__.'/fixtures/regex.json'), true, flags: JSON_THROW_ON_ERROR)['cases'] as $case) {
    if (!$case['valid']) {
        continue;
    }
    same($case['matches'], \TinQL\Internal\Regex::matches(\TinQL\Internal\Regex::compile($case['pattern']), $case['text'], new \TinQL\Internal\Budget(1000000)), 'budgeted oracle '.json_encode($case));
    ++$checks;
}
echo "$checks budgeted Rust-regex cases and deterministic cache/admission boundaries passed.\n";

// Native PHP accepts quantity suffixes in this INI setting. Compare isolated
// interpreter configurations; never mutate the application's global INI state.
foreach (['0', '1'] as $jit) {
    foreach ([['1M', '1048576'], ['1K', '1024'], ['1000000B', '1000000']] as [$quantity, $numeric]) {
        $results = [];
        foreach ([$quantity, $numeric] as $limit) {
            $process = proc_open([PHP_BINARY, '-d', 'display_errors=stderr', '-d', 'pcre.jit='.$jit, '-d', 'pcre.backtrack_limit='.$limit, __DIR__.'/fixtures/regex-ini.php'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            if ($process === false) {
                throw new RuntimeException('Could not start isolated regex INI probe.');
            }
            fclose($pipes[0]);
            $output = stream_get_contents($pipes[1]);
            fclose($pipes[1]);
            $error = stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            same(0, proc_close($process), $error);
            $results[] = json_decode($output, true, flags: JSON_THROW_ON_ERROR);
        }
        same($results[1], $results[0], $quantity.' matches '.$numeric.' with JIT='.$jit);
        foreach (['MATCHES [a-z]+', 'a*'] as $source) {
            same(['matches' => true, 'spans' => 1, 'weights' => 1], $results[0][$source]);
        }
        same($quantity === '1K' ? array_fill_keys(['matches', 'spans', 'weights'], LimitException::class) : ['matches' => false, 'spans' => 0, 'weights' => 0], $results[0]['MATCHES (a|aa)+']);
    }
}
echo "Native host regex quantities and fallback values agree in isolated JIT modes.\n";
