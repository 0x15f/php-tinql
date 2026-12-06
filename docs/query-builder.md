# Building TinQL queries

`TinQL\TinQuery` is an immutable expression. Start with a leaf, compose it, then
use `toTin()` (or cast to string) for database queries, or `toQuery()` for this
package’s matcher. Each operation preserves its operands and validates the
result against the same syntax and limits as `TinQL::parse()`. Validated
operands compose immutable AST nodes instead of reparsing the growing string.
Raw or context-sensitive syntax keeps the parser path. `toQuery()` materializes
original source offsets once and caches the executable query.

```php
use TinQL\TinQuery as Q;

$topic = Q::term('craft')->then(0, Q::term('beer'));
$query = $topic->or(Q::phrase('local brewery'))->inFirstWords(200);

$tin = $query->toTin();
$matches = $query->toQuery()->matches('We serve craft beer.');
$spans = $query->toQuery()->spans('We serve craft beer.');
```

## Literal text and syntax

`term($text)` and `phrase($text)` escape user input, including quotes, brackets,
backslashes, wildcards, keywords, and whitespace. Text still passes through the
selected document tokenizer: quoting does not make punctuation searchable when
the tokenizer discards it. Empty or invalid UTF-8 literals are rejected.

String operands in `and()`, `or()`, proximity methods, span relations, and lists
are **raw TinQL syntax**. This preserves the original Laravel builder API.
For untrusted input, construct each operand with `term()` or `phrase()`:

```php
$query = Q::term($input)->and(Q::term($otherInput));
$query = Q::anyOf(array_map(Q::term(...), $searchTerms));
```

Use `raw($expression)` for an explicitly authored expression. Parsing validates
syntax; it does not turn raw input into a literal. `wildcard($pattern)` and
`matches($pattern)` accept pattern syntax. Their factories require a single
pattern expression. Use `raw()` for combinations of patterns and operators.

## Methods

| Purpose        | Methods                                                                                                                                                              |
| -------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Leaves         | `term(text)`, `phrase(text)`, `raw(expression)`, `all()`, `wildcard(pattern)`, `matches(pattern)`, `fuzzy(term, distance = 2, prefix = null)`                        |
| Alternatives   | `anyOf(expressions)`, `atLeast(count, expressions)`, `atLeastPercent(percent, expressions)`, `allOf(expressions)`                                                    |
| Boolean        | `and(other)`, `or(other)`, `andNot(other)`                                                                                                                           |
| Proximity      | `then(gap, other)`, `near(gap, other)`, `within(width)`                                                                                                              |
| Span relations | `encloses(other)`, `notEncloses(other)`, `enclosedBy(other)`, `notEnclosedBy(other)`, `overlapping(other)`, `notOverlapping(other)`, `before(other)`, `after(other)` |
| Positions      | `inFirstWords(n)`, `inFirstPercent(n)`, `inLastWords(n)`, `inLastPercent(n)`, `inMiddlePercent(n)`, `inWords(low, high)`                                             |
| Weights        | `boost(factor)`                                                                                                                                                      |
| Output         | `toTin()`, `__toString()`, `toQuery()`                                                                                                                               |

Lists accept any iterable of builders or raw strings. Each item is grouped so
that a compound expression stays one alternative. Commas in literal terms are
quoted to preserve their meaning inside a list. Comma-bearing fuzzy terms and
range bounds are rejected when list syntax cannot represent them unchanged;
use separate terms or an explicit phrase. Empty lists are rejected.
Fuzzy terms must be a single bare TinQL term; use `raw()` for other fuzzy syntax.
Boosts accept finite values from 0 through 10000 and retain float precision.
Numeric parameters follow the parser’s unsigned 32-bit limits and production
TIN semantics, including percentages above 100. Position indices and span
relations follow [the compatibility guide](compatibility.md). At document level,
`AND NOT` excludes a document matching the right operand. Inside a span filter
such as `inFirstWords()`, it instead filters left spans by containment. `all()` does not match tokenless documents.

Invalid arguments raise `InvalidArgumentException`; invalid TinQL raises
`TinQL\Exception\ParseException`; construction limits raise
`TinQL\Exception\LimitException`. No SQL is generated. Bind the returned TinQL
string as a database parameter rather than interpolating it into SQL.

## Compile search text

`TinQueryCompiler` converts a search box value into a TinQL string without
Laravel or Scout dependencies:

```php
use TinQL\{TinQueryCompiler, TinQueryMode};

$compiler = new TinQueryCompiler();
$compiler->compileString('craft beer'); // craft beer (implicit AND)
$compiler->compileString('craft beer', TinQueryMode::Phrase); // "craft beer"
$compiler->compileString('beer OR wine', 'raw'); // beer OR wine
```

The default mode is `Terms`. Pass another `TinQueryMode` to the constructor to
change it; `defaultMode()` reports the setting. `Terms` splits on Unicode
whitespace and escapes each token. `Phrase` quotes the trimmed search text.
A blank search in either text mode becomes `*`, matching the older search-box
behavior. `Raw` validates and returns the supplied TinQL unchanged. All modes
reject invalid UTF-8. Unknown mode names are rejected.

## From the Laravel packages

These classes use namespace `TinQL` instead of
`JakeCasto\LaravelPlanetscaleTin\Query`. The fluent method names and raw-string
operand convention are preserved. The optional [Laravel integration](laravel.md) supplies Query Builder and
Eloquent macros. The optional [Scout driver](scout.md) provides model hooks through its separate provider.

The core builder additionally validates syntax during construction, groups list
items, protects whitespace and list separators in literal terms, and preserves
small boost factors instead of rounding to four decimals. A zero boost is valid,
as it is in TIN. These fixes mean invalid fragments previously accepted by the
old string builder fail earlier. Output can contain additional parentheses;
compare query behavior rather than exact formatting when migrating.
