# Performance

For the later OPcache and document-analysis work, see the [intensive profiling report](https://github.com/0x15f/php-tinql/blob/main/benchmarks/README.md). The figures below preserve the original v1.0.0 diagnostic; its width workload was corrected in the later report, so those absolute timings are not directly comparable.

On December 5, 2026, the warm matching benchmark ran on macOS arm64 with PHP 8.4.7 and CLI OPcache disabled. Each workload used one preanalyzed 13-token document and cached query plans, with seven rounds of 30,000 checks. The table reports medians; the committed JSON in `benchmarks/results/` also records the range, checksum, and peak memory.

The baseline is the production-compatible full span evaluator before the Boolean and fuzzy optimizations. Both versions run the same queries and document. All match checksums are identical.

| Workload | Before, µs/check | After, µs/check | Speedup |
| --- | ---: | ---: | ---: |
| mixed | 8.35 | 1.82 | 4.6× |
| exact | 3.79 | 0.90 | 4.2× |
| patterns | 10.57 | 1.65 | 6.4× |
| spans | 12.82 | 7.52 | 1.7× |

Peak allocated memory was 4 MiB in both runs. These are local measurements on a small shared-document workload, not throughput guarantees for arbitrary text. Nested span relations can still be expensive and are subject to expansion limits. Parsing, cold resource loading, document analysis, and `spans()` are outside these timings.

The gains come from dictionary membership checks, document-level Boolean/quorum short-circuiting, stopping pattern expansion on its first matching dictionary term, native ASCII Levenshtein distance, and linear ordered scans for plain-term phrases and proximity. Explicit phrase gaps and complex interval composition keep the full evaluator so production minimal-span behavior is preserved. Evaluation and fuzzy work share an operation budget.

Run `composer benchmark` to repeat the workload. The benchmark prints JSON and refuses inconsistent checksums between rounds. `tests/optimization.php` compares the fast paths to the full span evaluator across 6,259 cases, including repeated terms and every six-word sequence over a three-word alphabet for selected phrase/proximity rules.

For applications with many rules, share a `Document` and retain parsed `Query` objects. Calling `matches()` with raw strings repeats analysis. Use `spans()` only when the intervals are needed. Avoid benchmarking the first call alone: it includes resource loading and plan compilation.
