# Intensive performance profile — 2026-12-05

Baseline: `2eb24d89a8f5fc995f2c23dd8529709e2ea0aef4`. Runtime changes: `99745c4` (bounded tokenizer memoization, #3), `e1818af` (span sorting, #5), `58494b7` and `c378bf2` (optional OPcache data, #4).

Measured on PHP 8.4.7, Darwin arm64, with `intl` and `mbstring`. No JIT or global PHP configuration changes. The harness sets `opcache.enable_cli` explicitly and `opcache.file_update_protection=0` for consistent timing; request measurements also explicitly set `opcache.enable`. The default OPcache pool is 128MB. Full command lines, cache status, samples, checksums and min/max variation are in `results/intensive-2026-12-05/`.

## Method and workload coverage

`profile.php` warms the workload before seven timed rounds. A second batch reverses baseline/final order, giving fourteen per-operation samples per workload. Revisions run sequentially in separate PHP processes. The table below pools those fourteen samples and reports their median in microseconds. Check the raw samples before interpreting small differences: parse/compile is about 4% slower, Unicode fuzzy ranges from 0.98x to 1.01x, and unchanged very short paths show host scheduling noise.

Workloads include 256 distinct compiled rules sharing a document, mixed exact/pattern/proximity rules, one query across newly analyzed documents, 1,320-token ASCII documents, mixed Unicode/emoji documents, 1,501 distinct numeric tokens, English stemming, parse/compile, 2,000 output spans, Cartesian-heavy span operators, and 1,500-term ASCII/Unicode fuzzy dictionaries. Unicode fuzzy explicitly disables accent folding so the Unicode dynamic-programming path actually runs.

| Workload | OPcache off: before → after (µs) | Speedup | OPcache on: before → after (µs) | Speedup |
| --- | ---: | ---: | ---: | ---: |
| many_rules_shared_document | 1.42 → 1.39 | 1.03x | 1.23 → 1.23 | 1.00x |
| mixed_rules_shared_document | 2.03 → 1.81 | 1.12x | 1.68 → 1.61 | 1.04x |
| one_query_many_documents_ascii | 2,200.45 → 929.73 | 2.37x | 1,831.48 → 825.85 | 2.22x |
| analyze_ascii_repeated | 1,977.45 → 887.20 | 2.23x | 1,831.36 → 821.59 | 2.23x |
| analyze_unicode_repeated | 9,498.60 → 882.88 | 10.76x | 9,274.13 → 832.06 | 11.15x |
| analyze_ascii_unique | 2,120.67 → 1,913.01 | 1.11x | 1,940.67 → 1,772.28 | 1.10x |
| analyze_unicode_stemming | 22,027.41 → 1,004.85 | 21.92x | 20,020.66 → 958.29 | 20.89x |
| parse_compile | 18.67 → 19.49 | 0.96x | 18.00 → 18.79 | 0.96x |
| span_dense_union | 17,972.87 → 9,451.55 | 1.90x | 17,192.44 → 9,143.20 | 1.88x |
| span_heavy | 1,734.12 → 1,625.66 | 1.07x | 1,633.65 → 1,548.14 | 1.06x |
| fuzzy_unicode_dictionary | 8,484.97 → 8,627.86 | 0.98x | 8,339.86 → 8,296.83 | 1.01x |
| fuzzy_ascii_dictionary | 1,145.64 → 1,125.03 | 1.02x | 1,125.61 → 1,104.21 | 1.02x |

## Findings and changes

Repeated Unicode classification, folding and stemming dominated document analysis. The analyzer now memoizes at most 256 source pieces for one analysis only; source and normalized strings must each be at most 1,024 bytes. The retained strings are therefore bounded by 512KiB plus array metadata, independently of document size. It recomputes positions, original character/byte offsets and long-token handling for every occurrence. The unique-token workload also benefits from avoiding repeated whitespace classification; there is no unbounded process-wide dictionary cache.

Dense span unions repeatedly hashed and re-sorted minimal intervals that were already strictly ordered. Reversing the minimal output restores document order directly, and scalar sorting comparisons avoid temporary two-element arrays. Cartesian products, all candidate matches, operation charges and span caps remain intact. Consequently Cartesian-heavy queries and fuzzy matching show little change; these measurements do not imply broad sublinear improvements.

Unicode JSON tables were decoded into request-local PHP arrays even with OPcache enabled. The official generator now emits identical JSON/PHP twins with hashes in the manifest. Actually cached PHP literal arrays stay immutable in shared OPcache memory. JSON remains the fallback when OPcache functions are missing/disabled/restricted or resources are unsuitable. Automatic compilation conservatively skips any configured blacklist, file-size/file-age restrictions, full/restarting caches, and insufficient headroom (at least 1MiB and sixteen times source bytes). Already cached tables can still be used with those restrictions. This avoids repeated expensive compilation attempts for files OPcache cannot retain. The optional PHP twins add 781,675 source bytes; the Unicode license is retained unchanged.

## Fresh requests and cold processes

`requests.py` starts a disposable PHP built-in server. The first request includes cold OPcache compilation; each subsequent request has fresh PHP userland/statics while OPcache shared memory survives. This models request lifecycle, not FPM multiprocess throughput. The request parses a case-insensitive Unicode-property regex and analyzes a Unicode/emoji document. It records autoload, analysis, parsing and compile/match stages independently.

With OPcache enabled, the final 25-request batch records:

| Measurement | Before | After |
| --- | ---: | ---: |
| Steady request work, median (range) | 15.51ms (13.88–18.45) | 8.59ms (7.40–12.03) |
| Retained request memory | 13,298,112B | 54,912B |
| Steady request peak memory | 14,618,512B | 1,375,688B |
| Shared OPcache memory used | 9,631,040B | 15,616,840B |
| First request work, one observation | 32.20ms | 46.89ms |
| Fresh CLI process work, median (range), seven processes | 29.64ms (23.21–39.69) | 55.81ms (43.88–83.89) |
| Fresh CLI process peak memory | 14,633,408B | 21,930,608B |

The approximately 1.8x steady-request improvement trades a roughly 6MB shared allocation for about 13MB less request-local allocation. Cold compilation is slower and temporarily allocates more memory. Fresh enabled-OPcache CLI processes pay that cost repeatedly because they do not share the server's cache; this is not a cold-process optimization. Interpreter/server startup and HTTP overhead are separately recorded, vary substantially, and must not be mistaken for matcher work. The later cold/fallback probes ran with less control over host CPU load; treat their latency ranges as observations rather than precise projections. OPcache-disabled configurations continue using JSON. Cached-resource filenames in every request report demonstrate the actual path selected.

Fallback probes cover blacklisted resources, restricted API access, disabled OPcache functions, maximum file size, file-age protection and small cache pools. Their semantic checksum is identical. Absolute timings of these correctness probes are noisy and are not used to claim a fallback speedup. The capacity-limited probe demonstrates partial table caching without relying on `cache_full`: OPcache may reject a large table before marking the whole pool full.

## Semantic and resource verification

`semantic-checksum.php` runs the package's independently authored reference corpus against both revisions, hashing complete token offsets and public `matches`, `spans` and `weights` outputs, including exception classes/messages under operation/span limits. Both revisions produce **23,526 operations**, **5,478 limit exceptions**, SHA-256 **34150298091e3b8195657554da2d030fab00f4f69b97ef8ca66ec6b708538b30**. All benchmark match/span checksums also agree; the request checksum is **03e78328b26d5dae14dbf6f5441d939200c434a6e16df3e374178666781f6d0b** in every mode.

Full `composer verify` passed: 533 base checks; 2,687 production regressions; 72 tokenizer fixtures; 90 repeated-piece configurations spanning all 18 stemmers, offset/position/long-token modes and cache saturation; Unicode conformance; 5,280 regex comparisons; 6,259 optimized/full evaluator comparisons; dense span exact operation/span boundaries; 76 documented examples; 2,000 generated roundtrips/evaluations and 5,000 malformed probes; PHPStan level5; Pint; and PHP lint. Cached and fallback selection tests run separately. The pinned official UCD generator reproduces all eight resources and both conformance fixtures exactly. Source archive smoke passes with OPcache disabled and enabled and verifies the generated resources/license are included. Live SQL differential was not rerun in this isolated profiling task; production snapshots and the full evaluator are the semantic authorities here.

## Reproduction

Install dependencies in each independent checkout; do not share a `vendor` autoloader across worktrees. Copy the benchmark scripts from this revision into a baseline checkout of `2eb24d8` so inputs remain identical. Run revisions sequentially, repeat in reverse order, and retain all samples/checksums.

```sh
php -d opcache.enable_cli=0 -d opcache.file_update_protection=0 benchmarks/profile.php
php -d opcache.enable_cli=1 -d opcache.file_update_protection=0 benchmarks/profile.php
python3 benchmarks/requests.py --opcache 0
python3 benchmarks/requests.py --opcache 1
python3 benchmarks/requests.py --opcache 1 --mode process --requests 6
php benchmarks/semantic-checksum.php
```

The HTTP harness needs permission to bind loopback. It terminates its own server and uses temporary logs. `--ini key=value` adds settings only to that disposable PHP process. It never changes global PHP configuration. `--mode process` measures a new interpreter each time; its results are intentionally not labelled warm.

Historical `results/2026-12-05-before.json` and `after.json` are left intact. The old `run.php` input `(red AND shoes) WITHIN 3 WORDS` parsed as `WITHIN 3 AND WORDS`, so it did not exercise the intended width match. The corrected legacy harness and this expanded harness use `WITHIN 3` / `WITHIN 4` on both revisions. Their changed workloads must not be compared directly with the historical absolute timings. This benchmark correction and expanded evidence track #6.
