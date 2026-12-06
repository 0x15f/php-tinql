# Validation

The v1 candidate was checked locally on December 5, 2026 with PHP 8.4.7, then submitted to the PHP 8.2–8.5 CI matrix. CI results are available in the repository's [Actions history](https://github.com/0x15f/php-tinql/actions/workflows/ci.yml).

| Check | Coverage |
| --- | --- |
| Behavioral/API regressions | 533 checks |
| Production TIN 1.0.6 matching | 2,687 versioned regression cases, including the shared 2,614-case corpus |
| Live disposable SQL reference | 2,614 matching and 512 default-tokenizer comparisons; zero disagreements |
| Production analysis settings | 72 tokenizer configurations and samples for all 18 stemmers |
| Offsets and weights | Original-source offsets, shared-source chunks, expansion, boosts, repeated/negative branches |
| Unicode 16.0 | 1,093 official grapheme and 1,826 official word-boundary cases |
| Rust regex oracle | 5,280 authored full-token pattern comparisons |
| Optimized evaluator | 6,259 comparisons with the full span evaluator |
| Documentation | 76 examples with independently authored documents, Boolean assertions, and AST roundtrips |
| Generated fuzzing | 2,000 roundtrip/evaluation cases and 5,000 malformed-input probes |
| Build quality | Strict Composer validation/audit, PHPStan level 5, PSR-12 formatting, source/resource syntax checks, source-archive consumer smoke test |
| Generated resources | Checksum-pinned Snowball regeneration; Unicode data/fixture regeneration; locked Rust oracle fixture regeneration |

The hosted snapshots contain only authored literal inputs and metadata. No production application tables were queried. The committed [reference report](reference-report.json) records the original disposable matching baseline; hosted expected results are versioned under `tests/fixtures/`.

## 1.0.1 follow-up

The performance and parity changes are tracked in issues #3–#6 and #9, merged through separate PRs #7, #8, #10–#12. All six integrated CI jobs passed on main. Added checks cover 90 repeated-piece tokenizer configurations, dense span ordering and exact resource boundaries, 56 production position-gap cases, and nine optional-cache selection modes. Unicode JSON/PHP twins regenerate from the same pinned official inputs and compare exactly.

The [intensive profiling report](https://github.com/0x15f/php-tinql/blob/main/benchmarks/README.md) retains fourteen warm samples per workload, fresh request/process measurements, memory, cold-cache costs, and complete public-output checksums. Its 23,526-operation comparison includes 5,478 limit exceptions. These comparisons establish unchanged behavior for the performance patches; the position-gap correction has its own versioned production fixtures.

## Whole-package review follow-up

The review added JSON/native-cache boundary cases, bounded custom-token fuzzy
matching, incremental regex expansion limits, production grouped-comma and
empty-query behavior, and optional Laravel/Scout checks. The live disposable
corpus now contains 2797 matching cases with no disagreements; 183 new grouped
comma cases were captured independently from hosted TIN 1.0.6. PHP 8.2–8.5 and
Laravel 12/13 run in CI. Scout 10/11 and Laravel-without-Scout consumer checks
cover the optional driver separately, including real database indexing and
model hydration. Historical profiling and baseline counts above remain useful
records of the original releases.

## Documentation coverage ledger

The public production guide and all chapters of the pinned Lead language guide were reviewed. `tests/fixtures/documentation.json` exercises the production operator examples, introduction queries, and every fenced query in the recipes chapter, including the final compound security query. Other language and parser examples are covered by the authored corpus and API suite. This ledger maps the documented behavior families to executable checks; it does not import upstream test fixtures.

| Documentation family | Executable coverage |
| --- | --- |
| Terms, keywords, ranges, fuzzy, wildcard, regex | `run.php`, `examples.php`, `regex.php`, `production.php` |
| Phrases, escapes, gaps, slop, alternatives | `run.php`, `production.php`, `optimization.php`, `examples.php` |
| Boolean, quorum, boosts, precedence | `run.php`, `weights.php`, `production.php`, `fuzz.php` |
| Proximity, relations, width, positions | `production.php`, `optimization.php`, `examples.php`, `run.php` |
| Introduction and recipes | `examples.php` |
| Parser internals and error categories | `run.php`, `fuzz.php` |
| Index analysis options and stem order | `tokenizers.php`, `stemmers.php`, `offsets.php`, `unicode.php` |

The regex oracle uses the public Rust API. The official Snowball vocabularies were additionally sampled locally at 2,000 words per language: 36,000 total comparisons against the public SQL tokenizer, with no remaining differences after pinning French/Russian revisions and normalization order. The production language snapshots are independent confirmation on hosted TIN. Full vocabulary files are not distributed.

The release workflow reruns the complete CI before publishing a stable tag. Published source assets include a SHA-256 checksum. CI has no hosted database credentials and uses its own disposable SQL service plus the versioned hosted snapshots.
