# Regex aggregate-work accounting — issue #14

Baseline: `a15d4b34a6e752fc4aca59dadb4114b5b647133e` (v1.0.1). The baseline admitted `MATCHES (a|aa)+` against eighteen `a` characters followed by `b` with `maxOperations: 2`. Dictionary scans charged one unit per term while each regex/wildcard call could receive a 100,000 PCRE counter allowance.

The fix passes the shared evaluation Budget through the regex gateway in `matches()`, `spans()` and `weights()`, including generated wildcards. Subject bytes, representation analysis/copying and every PCRE attempt are admitted before work. Initial allowances depend on subject bytes and logical generated-program size, with expanded classes counted as one atom. Only a backtracking-limit error receives a geometrically larger, fully charged retry. The existing 100,000 ceiling and lower host settings remain in force. A costly single candidate can therefore finish if the aggregate budget permits; repeated expensive candidates cannot receive free retries. Other PCRE failures become `LimitException` immediately.

Prepared variants are quantized and bounded to 128 variants/2MB per evaluation; the logical-size cache is separately bounded to 128 programs/2MB. Cache misses and FIFO eviction have deterministic evaluation charges regardless of static cache warmth. Generated class contents are hexadecimal scalar ranges, allowing a native closing-bracket search instead of a PHP byte loop. This avoids repeatedly scanning large Unicode expansions in PHP. See [the compatibility policy](../docs/compatibility.md#aggregate-regex-and-wildcard-work) for the exact admission formula and intentional low-budget behavior changes.

## Measurements, not security assertions

PHP 8.4.7, PCRE version and JIT setting captured in the raw reports. Three sequential samples per case. Documents and queries are prepared outside the timed region. The script records outcomes as well as time; it makes no elapsed-time assertion. Baseline/new samples were taken on the same host, with substantial scheduling noise in some ordinary cases. These observations are not wall-clock guarantees.

For 32 repeated clauses and 500 distinct tokens consisting of eighteen `a` characters followed by `b` and a numeric suffix:

| Operation | v1.0.1 median (range) | Fixed median (range) | Outcome change |
| --- | ---: | ---: | --- |
| `matches()` | 570.31ms (542.49–598.45) | 2.04ms (1.50–2.23) | false → aggregate `LimitException` |
| `spans()` | 660.03ms (574.29–799.77) | 2.96ms (1.86–2.97) | empty → aggregate `LimitException` |
| `weights()` | 535.26ms (532.87–626.08) | 2.07ms (1.72–6.04) | empty → aggregate `LimitException` |

A separate cheap `MATCHES z+` repeated-clause case also fails the aggregate limit, independently of catastrophic backtracking (32×500 calls previously returned false with only about 16,000 dictionary charges). A single expensive false-match candidate retains its old result with an ample/default budget; no permanently reduced per-call ceiling was introduced.

Ordinary 1,500-term regex, wildcard and case-insensitive Unicode-property scans still return all 1,500 spans/weights with default limits. Accounting adds overhead: for example, ordinary regex weights measured 0.85ms → 1.87ms median. Raw ordinary samples contain large host-load outliers, so they support practicality/output preservation rather than a speedup claim. The expanded Unicode regex is approximately 10.5KB despite its small source expression; preparation is charged once per evaluation/cache miss, not multiplied by every subject byte.

## Deterministic verification

`tests/regex-budget.php` asserts all three public paths, span delegation, cheap/expensive aggregate exhaustion, ample-budget retries, 1,500-term ordinary scans, oversized wildcard-native failures, a caller-supplied 1.2MB single-grapheme token, exact admission boundaries, static-cache-warmth independence, arithmetic saturation/ceiling preservation, and both variant-count and byte-cap eviction/recharge behavior. It checks all 4,132 valid Rust-oracle cases through the Budget gateway. Both PCRE JIT modes pass. A separately configured lower host ceiling is retained without changing global INI.

Full `composer verify` passes, including the original 5,280 regex comparisons, 2,687 production cases, 6,259 optimized/full evaluator comparisons, tokenizer/stemmer/offset/Unicode suites, 56 position-gap cases, 2,000 generated roundtrips/evaluations and 5,000 malformed probes, PHPStan level5, Pint and lint. Very small evaluation budgets intentionally reject regex calls previously admitted by one dictionary unit; their historical exception checksum is not expected to remain identical. Unrestricted production outputs and budgeted oracle results agree.

`maxOperations` remains a conservative admission budget, not a measured PCRE/CPU instruction count or deadline. PHP cannot report consumed counters; PCRE's [internal counter differs under JIT](https://www.pcre.org/current/doc/html/pcre2api.html) and does not charge every operation in optimized loops/classes. Outer anchoring avoids per-offset counter resets. Parse/native compilation limits remain separate, and no linear-time guarantee is claimed.

Reproduce against separate checkouts using identical copies of the benchmark script:

```sh
php benchmarks/regex-budget.php
php benchmarks/regex-budget.php ordinary
php tests/regex-budget.php
php -d pcre.jit=0 tests/regex-budget.php
```

Raw samples: `results/regex-budget-2026-12-05/{before,ordinary-before,after}.json`. Timing comparisons deliberately record false/empty versus a limit error; they demonstrate earlier resource rejection, not faster computation of identical successful results.
