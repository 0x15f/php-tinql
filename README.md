# PHP TinQL

[![CI](https://github.com/0x15f/php-tinql/actions/workflows/ci.yml/badge.svg)](https://github.com/0x15f/php-tinql/actions/workflows/ci.yml)
[![Latest stable version](https://img.shields.io/packagist/v/0x15f/php-tinql)](https://packagist.org/packages/0x15f/php-tinql)
[![Total downloads](https://img.shields.io/packagist/dt/0x15f/php-tinql)](https://packagist.org/packages/0x15f/php-tinql)
[![License](https://img.shields.io/packagist/l/0x15f/php-tinql)](LICENSE)

Parse TinQL queries and match text in PHP, without a database or search service. By Jake Casto. PHP 8.2+, `ext-intl`, and `ext-mbstring`; original code is MIT licensed.

The compatibility target is **PlanetScale TIN 1.0.6**. This is an independent implementation built from public documentation and black-box SQL checks. No Lead implementation, grammar, or upstream test fixtures were ported. It is not affiliated with PlanetScale.

## Install

```sh
composer require 0x15f/php-tinql
```

OPcache is optional. When available, generated Unicode tables use cached PHP arrays so requests can share immutable data. The first cache fill compiles these tables; configurations that cannot cache the tables use the equivalent JSON data. Automatic compilation is conservatively skipped when any OPcache blacklist entries are configured. Both formats are generated from the same pinned official Unicode archive and retain its license.

## Match a document

```php
use TinQL\Document;
use TinQL\TinQL;

$query = TinQL::parse('(trail THEN/3 shoes) IN FIRST 20 WORDS');
$document = Document::analyze('Red trail running shoes');

$query->matches($document); // true
$query->spans($document);   // list<TinQL\Span>
$query->ast();              // immutable syntax tree
$query->toString();         // canonical TinQL
```

Both matching methods also accept a string. For many rules, analyze the document once and reuse it. Keep parsed queries in memory: each caches compiled plans for up to 16 tokenizer configurations. `matches()` short-circuits document Boolean operations and avoids producing spans where possible. `spans()` computes minimal matching intervals.

For a rule set on a request path, prepare it ahead of time:

```php
$prepared = $query->prepare($document->options);
$match = $prepared->matcher();
$matched = $match($document);
```

`prepare()` lowers the query once for a tokenizer configuration. Common short
rules compile to native PCRE; other rules keep the full evaluator. Prepared
objects can be stored in trusted application caches without reparsing. For a
PCRE-only hot loop, see [compiled rules and build-time caches](docs/performance.md).

For large rule sets where few rules apply to each document,
[`PreparedQuerySet`](docs/performance.md#compact-prepared-query-sets) indexes
terms and loads only candidate plans into memory during matching.

## Query language

| Feature                 | Examples                                                                       |
| ----------------------- | ------------------------------------------------------------------------------ |
| Terms                   | `shoes`, `CONTAINS shoes`, `wi-fi`                                             |
| Match all, exclusion    | `* AND NOT spam`                                                               |
| Wildcards               | `shoe*`, `s?ze`, `e-mail*`                                                     |
| Fuzzy, fixed prefix     | `shoes~1`, `shoes~0:2`                                                         |
| Whole-token regex       | `MATCHES [0-9]{2}`, `MATCHES (?i)abc`                                          |
| Inclusive lexical range | `apple TO pear`, `apple TO *`                                                  |
| Phrase, exact gap, slop | `"red shoes"`, `"red _ shoes"`, `"red shoes"~2`                                |
| Phrase alternatives     | `"[red blue] shoes"`                                                           |
| Boolean                 | `shoes AND NOT sandals`, `red OR blue`                                         |
| Alternatives, quorum    | `[red blue]`, `AT LEAST 50% OF [red blue shoes]`, `ALL OF [a b]`               |
| Proximity               | `trail THEN/2 shoes`, `trail NEAR/2 shoes`                                     |
| Width                   | `(trail NEAR/5 shoes) WITHIN 4`                                                |
| Span relations          | `ENCLOSES`, `ENCLOSED BY`, `OVERLAPPING`, their `NOT` forms, `BEFORE`, `AFTER` |
| Positions               | `IN FIRST 20 WORDS`, `IN LAST 25%`, `IN MIDDLE 50%`, `IN WORDS 2 TO 8`         |
| Boost                   | `shoes^2`, `(red OR blue)^1.5`                                                 |

Keywords are uppercase. Adjacent expressions imply AND; pass `new ParserOptions(implicitOperator: 'OR')` to change that. Alternatives accept whitespace or commas between expressions. Commas between digits remain part of a numeric term. Parenthesize nested postfix operators when repeating them or changing their documented order.

Production behavior sometimes differs from examples in the public guide. Tokenless documents never match, even `*`. Exact-gap phrases test minimal ordered candidates before their gaps. Repeated operands in span expressions need separate occurrences of the same operand stream. Positional **`IN WORDS` uses one-based word numbers in TIN 1.0.6**. See the [compatibility notes](docs/compatibility.md) for concrete cases.

## Tokenization

```php
use TinQL\TokenizerOptions;

$options = new TokenizerOptions(
    caseFold: true,
    accentFold: true,
    stemmer: 'en',
    maxTokenBytes: 256,
    longTokenPolicy: 'split', // split, discard, truncate
    preservePositionGaps: true,
    graphemes: 'emoji',      // emoji, retain, discard
    tokenizer: 'unicode',   // unicode, whitespace
);
$document = Document::analyze('Running shoes', $options);
TinQL::parse('run AND shoe')->matches($document); // true
```

Unicode analysis uses pinned Unicode 16.0 word and grapheme rules. ICU executes explicit word rules without locale dictionaries. Normalization applies lowercase, optional Snowball stemming, then accent folding. Ordinary query literals use that same pipeline; wildcard, fuzzy, and range literals skip stemming. Regex patterns are used as written against normalized tokens.

All 18 stemmers are bundled: `ar`, `da`, `nl`, `en`, `fi`, `fr`, `de`, `el`, `hu`, `it`, `no`, `pt`, `ro`, `ru`, `es`, `sv`, `ta`, `tr`. Stemming requires case folding. The generated Snowball algorithms retain their BSD license; Unicode data retains its Unicode license. See [third-party notices](THIRD_PARTY_NOTICES.md).

## Spans and custom tokens

Span positions are **zero-based, inclusive**. Character and byte offsets are **half-open** and refer to the original text. Character offsets count Unicode code points, so use `mb_substr`; use `substr` with byte offsets.

Each span exposes `startPos`, `endPos`, `startOffset`, `endOffset`, `startByte`, and `endByte`. Covering spans include intervening words. Relations retain the left operand's spans. Match-all and zero-threshold expressions can return true on a nonempty document without returning spans. Span-local `AND NOT` filters intervals by containment; document-level `AND NOT` excludes the whole document.

Offsets are conservative when normalization changes source length. Stemmed long-token chunks share the whole original word's bounds; scalar chunks split from an oversized grapheme share that grapheme's bounds. This mirrors observed TIN offsets rather than inventing a character mapping for transformed text.

```php
use TinQL\Token;

$document = Document::fromTokens([
    new Token('trail', 0, 0, 5, 0, 5),
    new Token('shoes', 2, 13, 18, 13, 18),
], positionCount: 3);
```

Custom terms must already be normalized. Supply the matching `TokenizerOptions` so queries are analyzed consistently. Positions must strictly increase; original start and end offsets must be nondecreasing. `positionCount` may include discarded trailing positions.

## Build queries in PHP

`TinQuery` is an immutable fluent builder. Call `toTin()` for a query string or
`toQuery()` to run it in process:

```php
use TinQL\TinQuery;

$query = TinQuery::term('security')
    ->near(5, TinQuery::anyOf([
        TinQuery::term('threat'),
        TinQuery::term('risk'),
    ]))
    ->inFirstWords(200);

$query->toQuery()->matches('A security threat was reported.'); // true
```

Use `term()` or `phrase()` for user input. String operands passed to combinators
such as `and()` or `anyOf()` are **raw TinQL**, as in the original Laravel builder;
`raw()` makes that choice explicit. Every generated expression is validated before
it is returned. See the [builder guide](docs/query-builder.md) for the full API,
search-text compilation, and migration details.

## Laravel and Eloquent

Laravel 12 and 13 discover the optional service provider automatically:

```php
Article::query()
    ->whereTin('content', $searchText)
    ->selectTinScore()
    ->orderByTinScore()
    ->limit(20)
    ->get();
```

Plain text is escaped and bound as a SQL parameter. These methods use your
PostgreSQL connection with the TIN extension; standalone PHP users do not need
Laravel. See the [Laravel guide](docs/laravel.md) for Eloquent, Query Builder,
configuration, and migration examples.

## Laravel Scout

Install `laravel/scout` alongside this package and set `SCOUT_DRIVER=tinql`.
The separate Scout provider auto-discovers, indexes `toSearchableArray()` in
owned PostgreSQL search tables, and returns your Eloquent models in relevance
order:

```php
Article::search('craft beer')->where('category', 'drinks')->paginate(20);
```

See the [Scout guide](docs/scout.md) for importing, configuration, query modes,
soft deletes, and lifecycle commands. Scout remains optional.

## AST, serialization, and weights

AST nodes expose `kind`, scalar `data`, and immutable `children`. `offset()` gives a source byte offset; `equals()` compares structure without source formatting.

```php
$json = json_encode($query, JSON_THROW_ON_ERROR);
$restored = TinQL::fromJson($json); // validates the query and exported AST

$query->weights();          // normalized literal-term weights
$query->weights($document); // includes dictionary expansion of patterns and ranges
```

Weights accumulate repeated terms and boosts, excluding negative/filter-only branches. They are useful inputs for a caller's scoring system; this package does not implement BM25 or corpus scoring. Prefer versioned JSON or native PHP serialization for persistent caches. Plain strings from `toString()` are canonical, but expanding implicit operators can make them exceed the original source-byte limit; reparse them with an adequate explicit byte limit. Structured caches retain a validated source spelling when necessary. Native caches also preserve custom parser options and are for trusted application data.

## Errors and limits

`TinQL\Exception\ParseException` exposes an `ErrorKind`, byte `offset`, and `detail`. The six categories are `Expected`, `EmptyAlternatives`, `EmptyPhrase`, `NumberOutOfRange`, `WildcardInRangeBound`, and `BoostOutOfRange`. Invalid UTF-8 is rejected. Analysis-dependent errors arise during compilation; call `$query->compile($options)` to check those before matching.

Defaults are 65,536 query bytes, depth 64, 4,096 nodes, 1,000,000 evaluation operations, and 10,000 spans. Configure `ParserOptions` and `EvaluationOptions` to change them. Numeric arguments must fit u32; boosts must be finite and between 0 and 10,000. These are work limits, not wall-clock deadlines. Short-circuit matching can finish without visiting an expensive branch; requesting all spans can exceed limits for the same query.

Regex follows the Rust regex dialect, translated independently to bounded PCRE with explicit Unicode sets. Flags, named groups, Unicode properties, class operations, boundary variants, and repetition are supported. User-authored lookaround, backreferences, recursion, and PCRE directives are rejected. TIN's literal grammar constrains nested brackets; see [regex details and limits](docs/compatibility.md#regex). PCRE does not provide Rust regex's linear-time guarantee. Limit failures raise `TinQL\Exception\LimitException`, never a silent nonmatch.

The in-process matcher does not implement indexing, storage, corpus scoring, or highlight rendering. The optional Laravel and Scout adapters delegate database indexing and ranking to PostgreSQL TIN.

## Development

```sh
composer install
composer verify
composer benchmark
```

CI runs PHP 8.2–8.5, production TIN snapshots, Unicode conformance, an independent Rust regex oracle, generated-data checks, and strict SQL comparisons against a pinned disposable Lead image. Hosted TIN snapshots record their version and capture date; they are not a claim about every future server release.

Read [compatibility](docs/compatibility.md), [validation](docs/validation.md), [performance](docs/performance.md), [provenance](docs/provenance.md), and [contributing](CONTRIBUTING.md).
