# Performance

Analyze each document once and retain your rules. Passing a string to every
`matches()` call repeats tokenization; rebuilding fluent queries repeats
construction. Compilation and document analysis belong outside the inner rule
loop.

## Prepare rules once

```php
use TinQL\{Document, TinQL, TokenizerOptions};

$options = new TokenizerOptions();
$prepared = TinQL::parse('size THEN/2 MATCHES ^[0-9]+$')->prepare($options);
$match = $prepared->matcher();

$document = Document::analyze('red dress size 10 for her', $options);
$matched = $match($document);
$spans = $prepared->spans($document);
```

`Query::prepare()` caches an executable plan per tokenizer configuration.
`Query::compile()` retains its existing meaning: return the lowered AST.
Existing `matches()` and `spans()` calls use prepared plans automatically. The
compiled callable removes more dispatch from loops evaluating many rules.
Prepared queries reject documents analyzed with different tokenizer settings.

Prepared plans retain dictionary lookups for exact-term boolean membership,
where they are faster than scanning with PCRE. Native plans cover terms,
alternatives, exact phrases, simple character-class
regexes, bounded THEN/NEAR, absolute word windows, and first-word windows.
Document-level AND, OR, AND NOT, all-of and one-of membership can combine these
plans. Span composition keeps its own semantics; compiling boolean membership
does not replace the full span evaluator for an AND tree.

TinQL regexes have no PHP delimiters: use `matches('^[0-9]+$')`, rather than
`matches('/^[0-9]+$/')`. Slashes in the latter pattern are literal characters.

## Build-time caches

Prepared objects contain the lowered tree and executable plans. Unlike source
`Query` serialization, loading them does not reparse or recompile TinQL:

```php
// Build step, using the same package version and tokenizer settings as runtime.
$prepared = array_map(static fn ($query) => $query->prepare($options), $queries);
file_put_contents('rules.cache', serialize($prepared));

// Application startup: load only a cache produced by your own build.
$prepared = unserialize(file_get_contents('rules.cache'));
$matchers = array_map(static fn ($rule) => $rule->matcher(), $prepared);
```

Rebuild these caches when deploying a different package version or tokenizer
configuration. Native PHP caches are trusted application data; use the validated
source/JSON query formats at external input boundaries.

## Compact prepared query sets

Use `PreparedQuerySet` when you have many rules and only a few are likely
to match each document. Build the set once. Supplying queries through a
generator lets PHP release each parsed query as the build progresses.

```php
use TinQL\{Document, PreparedQuerySet, TinQL};

$rules = ['"green apple"', 'red THEN/1 dress', 'MATCHES ^[0-9]+$'];
$queries = static function () use ($rules): Generator {
    foreach ($rules as $rule) {
        yield TinQL::parse($rule);
    }
};
$set = new PreparedQuerySet($queries());

$document = Document::analyze('red summer dress');
$hits = [];
foreach ($set->candidates($document) as $id => $plan) {
    if ($plan->matches($document)) {
        $hits[] = $id;
    }
}
// $hits === [1]
```

IDs are zero-based input positions. Input keys are ignored and duplicate
rules keep separate positions. Pass the same tokenizer options to the set
and the document. The index uses normalized terms from the compiled query.
A phrase requires all its terms, so the index can choose one. An OR needs
coverage of every branch. Rules without a safe term filter, such as a
standalone regex, are always candidates.

Call `matches()` or `spans()` on each candidate with the same document.
Iteration restores plans in input order. Collecting the plans into an
array defeats the memory benefit. Skipped plans incur no evaluation work
and cannot raise an evaluation limit error.

Each plan is serialized separately and compressed when zlib is available.
Cache sets only in trusted application storage. Rebuild after changing
queries, tokenizer settings or package version. A compressed cache also
requires zlib on the reader.

Building and restoring plans costs time. If most plans qualify on every
document, an array of prepared queries will usually be faster. Run
`php benchmarks/prepared-set.php` to compare retained PHP memory after
cache restore, build time, candidate count and lookup time.

## Export PCRE for the inner loop

For supported rules, `PreparedQuery::toPcre()` returns the compiled PCRE string.
`Document::toPcreSubject()` returns its opaque binary subject, or `null` when the
document needs the general evaluator. Exported patterns can live in an ordinary
PHP array returned by a file and shared through OPcache. PHP's PCRE cache compiles
the native program on first use in each worker.

```php
// Build step. Keep the prepared plans too, for fallback rules and documents.
$patterns = array_map(static fn ($rule) => $rule->toPcre(), $prepared);
file_put_contents('rules.php', '<?php return '.var_export($patterns, true).';');

// Request path. Analyze with the tokenizer settings used during the build.
$patterns = require 'rules.php';
$subject = $document->toPcreSubject();
foreach ($patterns as $id => $pattern) {
    if ($pattern === null || $subject === null) {
        $matched = $prepared[$id]->matches($document);
    } else {
        $result = preg_match($pattern, $subject);
        if ($result === false) {
            throw new RuntimeException(preg_last_error_msg());
        }
        $matched = $result === 1;
    }
}
```

The PCRE string and subject must use the same tokenizer settings and package
version. Treat the subject as opaque: regex offsets refer to its internal token
representation. Use `spans()` for original character and byte coordinates.
Direct PCRE execution follows normal PHP error handling and offers no custom
`EvaluationOptions`; use the checked callable when those details should remain
inside the package.

## Bounds and fallback

A native subject is available for at most 64 dense tokens and 1,024 normalized
token bytes, with no embedded NUL. Other documents use the general evaluator.
Native plans admit at most 32 atoms, 64 logical regex work units and a bounded
PCRE program. Regexes with branching or nested repetition keep metered matching.
These admission bounds fit the default operation and span limits. Explicit
`EvaluationOptions` always select metered evaluation, including small exact
budgets. The checked methods also respect changed host PCRE limits.

No result is memoized by document identity. A new document goes through matching
normally; sharing a document saves analysis and its token-stream construction.

## Issue #47 benchmark

The committed harness reproduces all eight reported shapes, both with the posted
slash-delimited patterns and with the intended numeric patterns. It measures 300
separate query objects against the same six-token document. The hand-written
PCRE comparison is equivalent for this ASCII fixture; it is not a substitute for
the Unicode, position-gap and span conformance suites.

Measurements on December 6, 2026: macOS arm64, PHP 8.4.7, CLI OPcache enabled,
PHP JIT disabled, PCRE JIT enabled. Values below are local medians, not latency
guarantees. JSON reports retain p95, environment and matching checksums.

| 300 rules, corrected numeric patterns |   v1.2.0 | Compiled implementation |
| ------------------------------------- | -------: | ----------------------: |
| `matches()`                           | 1.114 ms |                0.171 ms |
| `spans()`                             | 2.091 ms |                0.498 ms |
| Checked compiled callable             |        — |                0.093 ms |
| Exported PCRE                         |        — |                0.033 ms |
| Hand-written PCRE baseline            | 0.028 ms |                0.028 ms |

On this fixture, automatic matching is about six times faster. Exported PCRE
is close to the hand-written PCRE baseline; constructing Span objects and
checking general query contracts still costs more than a bare native call.
All matching checksums agree.

Run the harness yourself:

```sh
php -d opcache.enable_cli=1 benchmarks/rules.php
TINQL_BENCH_SOURCE=/path/to/v1.2.0 php -d opcache.enable_cli=1 benchmarks/rules.php
```

`TINQL_BENCH_ITERATIONS` adjusts the per-shape loop count. Batch measurements use
200 rounds. The reports are in `benchmarks/results/issue47-*.json`. Existing
larger-document and analyzer benchmarks remain in `benchmarks/README.md`.
