# PHP TinQL

An independent TinQL parser and in-process text matcher by Jake Casto. Composer name: **`0x15f/php-tinql`**. MIT licensed. PHP 8.2+, `ext-intl`, and `ext-mbstring`.

**Pre-release.** All documented operator families have implementations, but full TIN compatibility has not been established. The strict reference test currently reports disagreements with Lead. Read [compatibility](docs/compatibility.md) before adopting this package.

This project uses PlanetScale's public [TinQL guide](https://github.com/planetscale/lead/tree/main/tinql/docs/src) as a behavioral specification. It is independently implemented and is not affiliated with or endorsed by PlanetScale. Lead's implementation, grammar, and test fixtures have not been ported or included.

## Try it locally

The package has not been published to Packagist yet. In this checkout:

```sh
composer install
composer test
composer fuzz
php tests/benchmark.php
```

After publication, installation will be `composer require 0x15f/php-tinql`.

```php
use TinQL\Document;
use TinQL\TinQL;

$query = TinQL::parse('(trail THEN/3 shoes) IN FIRST 20 WORDS');
$document = Document::analyze('Red trail running shoes');

$query->matches($document); // true
$query->toString();        // trail THEN/3 shoes IN FIRST 20 WORDS
$query->ast();             // immutable TinQL\Ast\Node tree
$query->spans($document);  // list<TinQL\Span>
```

`matches()` and `spans()` also accept a string for convenience. Analyze a document once and share it when evaluating many queries. Keep query objects in memory: each caches its lowered runtime plan per tokenizer configuration (up to 16 configurations).

## Language

| Feature | Example |
| --- | --- |
| Terms and explicit terms | `shoes`, `CONTAINS shoes`, `wi-fi` |
| Match all and exclusion | `* AND NOT spam` |
| Wildcards | `shoe*`, `s?ze`, `e-mail*` |
| Fuzzy, fixed prefix | `shoes~1`, `shoes~0:2` |
| Full-token regex | `MATCHES [0-9]{2}` |
| Inclusive lexical ranges | `apple TO pear`, `apple TO *` |
| Phrases, gaps, slop | `"red _ shoes"`, `"red shoes"~2` |
| Phrase alternatives | `"[red blue] shoes"` |
| Boolean expressions | `shoes AND NOT sandals`, `red OR blue` |
| Alternatives and minimum match | `[red blue]`, `AT LEAST 50% OF [red blue shoes]`, `ALL OF [a b]` |
| Ordered/unordered proximity | `trail THEN/2 shoes`, `trail NEAR/2 shoes` |
| Width limit | `(trail NEAR/5 shoes) WITHIN 4` |
| Span relations | `ENCLOSES`, `ENCLOSED BY`, `OVERLAPPING`, their `NOT` variants, `BEFORE`, `AFTER` |
| Position filters | `IN FIRST 20 WORDS`, `IN LAST 25%`, `IN MIDDLE 50%`, `IN WORDS 2 TO 8` |
| Boost | `shoes^2`, `(red OR blue)^1.5`, `shoes^1e3` |

Keywords are uppercase and use word boundaries. Adjacent expressions imply AND; choose OR with `new ParserOptions(implicitOperator: 'OR')`. Whitespace in alternatives separates complete expressions rather than inserting a Boolean operator. Commas between digits remain part of a numeric term.

## AST and caching

AST nodes have a `Kind` enum, scalar attributes in `data`, and immutable `children`. Source byte positions are accessible with `offset()` for primary nodes; wrapper nodes inherit their first child’s position. Positions are excluded from canonical JSON. Use `equals()` for structural equality independent of source formatting.

```php
$query->ast()->equals(TinQL::parse($query->toString())->ast()); // true

$json = json_encode($query, JSON_THROW_ON_ERROR); // versioned canonical query + AST
$restored = TinQL::fromJson($json);              // reparses and validates both
$restored = unserialize(serialize($query), ['allowed_classes' => [\TinQL\Query::class]]);
```

Prefer canonical strings or JSON for persistent caches. Native serialization is for trusted application caches. Imports enforce parser limits. `weights()` returns normalized literal-term weights, accumulating repeated terms and boosts while excluding negated/filter-only branches. Regex, wildcard, fuzzy expansion, and range weights require a document dictionary; see the compatibility notes.

## Tokens and spans

Positions are **zero-based and inclusive** at both ends. Character offsets count Unicode code points and are **half-open**. Byte offsets are also half-open. Positional query syntax uses **one-based** word numbers.

A span exposes `startPos`, `endPos`, `startOffset`, `endOffset`, `startByte`, and `endByte`. Use character offsets with `mb_substr`, or byte offsets with `substr`. Offsets refer to the original text before normalization. A match-all or zero-threshold query can match without returning any spans. Conjunctions, minimum-match expressions, and proximity construct covering spans; alternatives return their candidate spans, while relations retain the left side.

To supply your own analysis:

```php
use TinQL\Token;

$document = Document::fromTokens([
    new Token('trail', 0, 0, 5, 0, 5),
    new Token('shoes', 2, 13, 18, 13, 18),
], positionCount: 3);
```

Terms must already be normalized. Pass tokenizer options describing that normalization, so query literals use the same analysis. Tokens must have strictly increasing positions and nonoverlapping original offsets. `positionCount` includes discarded trailing positions.

## Analysis

Default analysis uses independently authored Unicode word-boundary rules executed by ICU, lowercase conversion, canonical accent removal, emoji tokens, and a 256-byte normalized-token limit. Long tokens split into UTF-8-safe chunks. CJK defaults to individual characters, rather than dictionary segmentation.

```php
use TinQL\TokenizerOptions;

$options = new TokenizerOptions(
    caseFold: true,
    accentFold: true,
    maxTokenBytes: 256,
    longTokenPolicy: 'split', // also discard, truncate, error
    preservePositionGaps: true,
    emoji: true,
);
$document = Document::analyze($text, $options);
```

Fuzzy uses bounded, Unicode-aware Levenshtein distance with a fixed prefix, without transposition edits. Wildcard literals are analyzed into token-aligned regex/phrase slots. A wildcard without an analyzable literal matches nothing. Altered wildcard/fuzzy literals and invalid range bounds raise errors instead of broadening a search.

Optional Snowball integration uses `wamania/php-stemmer:^3.0`:

```sh
composer require 'wamania/php-stemmer:^3.0'
```

Then use `new TokenizerOptions(stemmer: 'en')`. Unsupported languages fail explicitly. This adapter does not yet cover every TIN stemmer language or establish algorithm-version parity. ICU and PCRE Unicode versions can also differ from TIN's; the compatibility report tracks the remaining work.

## Errors and limits

`TinQL\Exception\ParseException` exposes `kind` (`ErrorKind`) and a UTF-8 **byte** `offset`. The six language categories are `Expected`, `EmptyAlternatives`, `EmptyPhrase`, `NumberOutOfRange`, `WildcardInRangeBound`, and `BoostOutOfRange`. Invalid UTF-8 is rejected. Analyzer-dependent errors occur when lowering for a tokenizer configuration, which can be requested early with `$query->compile($options)`.

Defaults: 65,536 query bytes, 64 AST/parser levels (configurable up to 128), 4,096 nodes, 1,000,000 evaluation operations, and 10,000 intermediate/output spans. Numeric operator arguments must fit u32; boosts must be finite and in `[0, 10000]`. Configure `ParserOptions` and `EvaluationOptions` to change the resource limits. Exceeding a resource or regex execution limit raises `LimitException`; it never silently becomes a nonmatch.

`MATCHES` accepts a conservative portable regex subset. It validates syntax at parse time, anchors the whole token, and applies fixed PCRE match/depth limits. Backreferences, lookaround, recursion, verbs, atomic groups, possessive quantifiers, and unsupported syntax are rejected. Unicode shorthand classes are translated explicitly. This is not a promise of Rust regex's linear-time guarantee or complete regex syntax coverage. See [regex compatibility](docs/compatibility.md#regex).

Scoring, highlighting formats, indexing, and storage are outside this package.

## Validation

`composer tokenizer-reference` compares default analysis with the reference SQL tokenizer. `composer test` runs independent behavioral and API regressions. `composer fuzz` checks generated roundtrips, matching invariants, and malformed inputs. Reference tests are strict: any disagreement exits nonzero.

```sh
TINQL_REFERENCE_DSN='pgsql:host=127.0.0.1;port=5432;dbname=tinql' \
TINQL_REFERENCE_USER=postgres TINQL_REFERENCE_PASSWORD=local-password \
composer differential
```

The reference database must already have the `tin` extension installed. The manual reference workflow creates an isolated Lead service. Real hosted TIN validation requires an explicitly supplied test database; no production database is selected automatically.

See [contributing](CONTRIBUTING.md), [provenance](docs/provenance.md), and [compatibility](docs/compatibility.md).
